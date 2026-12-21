<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $defaultNames = [
            'Land Development',
            'Architectural Design',
            'Engineering & Consultancy',
            'Soil Testing',
            'Foundation Work',
            'Structural Construction',
            'Brick & Masonry Work',
            'Roofing & Slab Work',
            'Electrical Work',
            'Plumbing & Sanitary',
            'Lift & Elevator',
            'Flooring & Tiles',
        ];
        $now = now();

        foreach ($defaultNames as $index => $name) {
            DB::table('milestones')->insertOrIgnore([
                'name' => $name,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $legacyNames = DB::table('project_milestones')
            ->select('milestone_name')
            ->distinct()
            ->orderBy('milestone_name')
            ->pluck('milestone_name');

        foreach ($legacyNames as $legacyName) {
            $name = trim((string) $legacyName);
            if ($name === '' || $this->catalogIdFor($name) !== null) {
                continue;
            }

            DB::table('milestones')->insert([
                'name' => $name,
                'sort_order' => ((int) DB::table('milestones')->max('sort_order')) + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('project_milestones', function (Blueprint $table) {
            $table->foreignId('milestone_id')
                ->nullable()
                ->after('project_id')
                ->constrained('milestones')
                ->nullOnDelete();
        });

        DB::table('project_milestones')
            ->select(['id', 'milestone_name'])
            ->orderBy('id')
            ->chunk(100, function ($projectMilestones) {
                foreach ($projectMilestones as $projectMilestone) {
                    $milestoneId = $this->catalogIdFor(trim((string) $projectMilestone->milestone_name));
                    if ($milestoneId !== null) {
                        DB::table('project_milestones')
                            ->where('id', $projectMilestone->id)
                            ->update(['milestone_id' => $milestoneId]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('project_milestones', function (Blueprint $table) {
            $table->dropForeign(['milestone_id']);
            $table->dropColumn('milestone_id');
        });

        Schema::dropIfExists('milestones');
    }

    private function catalogIdFor(string $name): ?int
    {
        $id = DB::table('milestones')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->value('id');

        return $id === null ? null : (int) $id;
    }
};
