<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Notices need a third status, 'rejected' (Phase 2): a representative
 * notice the admin declines must be recorded as rejected, not
 * silently deleted. The original enum only allowed draft/published.
 *
 * doctrine/dbal is not installed, so the column cannot be changed
 * with ->change(). MySQL: MODIFY the enum in place. SQLite: the
 * enum is a VARCHAR with a CHECK constraint, so the table is
 * rebuilt with the wider check (data is copied across).
 */
return new class extends Migration
{
    protected const STATUSES = ['draft', 'published', 'rejected'];

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSqliteTable(self::STATUSES);
        } else {
            DB::statement("ALTER TABLE notices MODIFY COLUMN status ENUM('draft','published','rejected') NOT NULL DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        // Rejected notices become drafts again before narrowing.
        DB::table('notices')->where('status', 'rejected')->update(['status' => 'draft']);

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSqliteTable(['draft', 'published']);
        } else {
            DB::statement("ALTER TABLE notices MODIFY COLUMN status ENUM('draft','published') NOT NULL DEFAULT 'draft'");
        }
    }

    protected function rebuildSqliteTable(array $statuses): void
    {
        DB::statement('ALTER TABLE notices RENAME TO notices_old');
        // The rename keeps the old index alive under the same name —
        // drop it before the new table re-creates it.
        DB::statement('DROP INDEX IF EXISTS notices_status_publish_date_index');

        Schema::create('notices', function (Blueprint $table) use ($statuses) {
            $table->id();
            $table->foreignId('madrasah_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->date('publish_date')->nullable();
            $table->enum('status', $statuses)->default('draft');
            $table->timestamps();

            $table->index(['status', 'publish_date']);
        });

        DB::statement('INSERT INTO notices (id, madrasah_id, title, body, publish_date, status, created_at, updated_at) SELECT id, madrasah_id, title, body, publish_date, status, created_at, updated_at FROM notices_old');

        Schema::dropIfExists('notices_old');
    }
};
