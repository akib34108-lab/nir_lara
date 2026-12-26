<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NiraDocumentService;
use App\Services\NiraKnowledgeService;
use App\Models\Client;
use App\Models\Projects;
use App\Models\Sites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Barryvdh\DomPDF\Facade\Pdf;
use ZipArchive;
use Tests\TestCase;

class NiraChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_requires_a_sanctum_user(): void
    {
        $this->postJson('/api/chatbot/chat', ['message' => 'Hello'])
            ->assertUnauthorized();
    }

    public function test_authenticated_chat_streams_ollama_deltas_with_transient_history(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake([
            '*api/chat' => Http::response(
                "{\"message\":{\"content\":\"Hello \"},\"done\":false}\n".
                "{\"message\":{\"content\":\"from Nira.\"},\"done\":false}\n".
                "{\"done\":true}\n"
            ),
        ]);

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'Continue',
            'history' => [
                ['role' => 'user', 'content' => 'Say hello'],
                ['role' => 'assistant', 'content' => 'Hi'],
            ],
        ]);

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8');

        $stream = $response->streamedContent();
        $this->assertStringContainsString('"type":"delta","content":"Hello "', $stream);
        $this->assertStringContainsString('"type":"delta","content":"from Nira."', $stream);
        $this->assertStringContainsString('"type":"done"', $stream);

        Http::assertSent(function (ClientRequest $request): bool {
            $messages = $request['messages'];

            return $request['stream'] === true
                && collect($messages)->contains(fn (array $message): bool => $message === [
                    'role' => 'user',
                    'content' => 'Say hello',
                ]);
        });
    }

    public function test_web_search_requires_a_configured_tavily_key(): void
    {
        Sanctum::actingAs(User::factory()->create());
        config(['services.tavily.api_key' => null]);

        $this->postJson('/api/chatbot/chat', ['message' => 'Search the web for the latest construction rules'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Web search is not configured. Set TAVILY_API_KEY in the Laravel environment and try again.');
    }

    public function test_web_search_returns_only_http_sources_and_supplies_search_context(): void
    {
        Sanctum::actingAs(User::factory()->create());
        config(['services.tavily.api_key' => 'test-key']);
        Http::fake([
            'https://api.tavily.com/search' => Http::response([
                'answer' => 'A current public summary.',
                'results' => [
                    [
                        'title' => 'Trusted reference',
                        'url' => 'https://example.test/article',
                        'content' => 'Useful public reference text.',
                    ],
                    [
                        'title' => 'Unsafe reference',
                        'url' => 'javascript:alert(1)',
                        'content' => 'Do not render this source.',
                    ],
                ],
            ]),
            '*api/chat' => Http::response("{\"message\":{\"content\":\"Here is the summary.\"},\"done\":true}\n"),
        ]);

        $response = $this->postJson('/api/chatbot/chat', [
            'message' => 'Search the web for the latest building guidance',
        ])->assertOk();

        $stream = $response->streamedContent();
        $this->assertStringNotContainsString('javascript:alert', $stream);
        preg_match('/data: (.+)\n/', $stream, $sourceEvent);
        $this->assertSame(
            'https://example.test/article',
            json_decode($sourceEvent[1], true)['sources'][0]['url']
        );

        Http::assertSent(function (ClientRequest $request): bool {
            if (! str_contains($request->url(), 'api/chat')) {
                return false;
            }

            return str_contains($request['messages'][0]['content'], 'Useful public reference text.');
        });
    }

    public function test_temporary_text_document_is_included_without_storing_it(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake([
            '*api/chat' => Http::response("{\"message\":{\"content\":\"Summary ready.\"},\"done\":true}\n"),
        ]);

        $response = $this->post('/api/chatbot/chat', [
            'message' => 'Summarize this note',
            'document' => UploadedFile::fake()->createWithContent('notes.txt', 'Temporary document content'),
        ]);

        $response->assertOk();
        $this->assertStringContainsString('"type":"done"', $response->streamedContent());

        Http::assertSent(fn (ClientRequest $request): bool => collect($request['messages'])
            ->contains(fn (array $message): bool => str_contains($message['content'], 'Temporary document content')));
    }

    public function test_docx_text_is_extracted_from_a_temporary_upload(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'nira-docx-');
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $archive->addFromString(
            'word/document.xml',
            '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>DOCX temporary text</w:t></w:r></w:p></w:body></w:document>'
        );
        $archive->close();

        try {
            $upload = new UploadedFile(
                $path,
                'notes.docx',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                null,
                true
            );

            $this->assertSame('DOCX temporary text', (new NiraDocumentService)->extract($upload));
        } finally {
            unlink($path);
        }
    }

    public function test_unreadable_pdf_returns_a_validation_error(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/chatbot/chat', [
            'message' => 'Summarize this document',
            'document' => UploadedFile::fake()->createWithContent('broken.pdf', 'not a PDF'),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'The PDF is unreadable or encrypted.');
    }

    public function test_pdf_text_is_extracted_from_a_temporary_upload(): void
    {
        $pdfContents = Pdf::loadHTML('<html><body><p>Temporary PDF text</p></body></html>')->output();
        $upload = UploadedFile::fake()->createWithContent('notes.pdf', $pdfContents);

        $this->assertStringContainsString('Temporary PDF text', (new NiraDocumentService)->extract($upload));
    }

    public function test_public_project_context_does_not_include_financial_columns(): void
    {
        $client = Client::create([
            'name' => 'Internal client contact',
            'company_name' => 'Public client company',
            'email' => 'private@example.test',
            'phone' => '0100000000',
        ]);

        Projects::create([
            'client_id' => $client->id,
            'project_code' => 'NIRA-PUBLIC-01',
            'project_name' => 'Nira public project',
            'description' => 'Public project description',
            'site_address' => 'Main Road',
            'city' => 'Dhaka',
            'start_date' => '2026-01-01',
            'expected_end_date' => '2027-01-01',
            'estimated_budget' => 987654321,
            'status' => 'active',
            'progress' => 35,
        ]);

        Sites::create([
            'project_code' => 'NIRA-SITE-01',
            'project_name' => 'Nira public site',
            'project_status' => 2,
            'address' => 'Site Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'total_shares' => 250,
            'per_share_value' => 123456,
            'estimated_project_budget' => 87654321,
        ]);

        $context = (new NiraKnowledgeService)->contextFor('What projects and sites are available?');

        $this->assertStringContainsString('Nira public project', $context);
        $this->assertStringContainsString('Nira public site', $context);
        $this->assertStringNotContainsString('987654321', $context);
        $this->assertStringNotContainsString('123456', $context);
        $this->assertStringNotContainsString('87654321', $context);
        $this->assertStringNotContainsString('private@example.test', $context);
    }
}
