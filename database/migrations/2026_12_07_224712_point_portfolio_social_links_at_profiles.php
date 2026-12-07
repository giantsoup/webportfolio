<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_GITHUB_URL = 'https://github.com/giantsoup';

    private const NEW_LINKEDIN_URL = 'https://www.linkedin.com/in/taylor-oyer';

    /**
     * Homepage URLs that were stored as placeholders instead of profile links.
     *
     * @var array<string, list<string>>
     */
    private const PLACEHOLDERS = [
        'github_url' => [
            'https://github.com',
            'https://github.com/',
            'https://www.github.com',
            'https://www.github.com/',
            'http://github.com',
            'http://github.com/',
            'http://www.github.com',
            'http://www.github.com/',
        ],
        'linkedin_url' => [
            'https://linkedin.com',
            'https://linkedin.com/',
            'https://www.linkedin.com',
            'https://www.linkedin.com/',
            'http://linkedin.com',
            'http://linkedin.com/',
            'http://www.linkedin.com',
            'http://www.linkedin.com/',
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $profiles = [
            'github_url' => self::NEW_GITHUB_URL,
            'linkedin_url' => self::NEW_LINKEDIN_URL,
        ];

        foreach ($profiles as $column => $profile) {
            $placeholders = self::PLACEHOLDERS[$column];
            $settings = DB::table('portfolio_settings')->whereIn($column, $placeholders);

            foreach ($placeholders as $homepage) {
                $settings->orWhereLike($column, $homepage.'?%')->orWhereLike($column, $homepage.'#%');
            }

            $settings->update([
                $column => $profile,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * Intentionally a no-op: the placeholders were broken links, and the profile
     * URLs may since have been saved by an admin, so rolling back must not touch them.
     */
    public function down(): void
    {
        //
    }
};
