<?php
namespace Tests\Feature;
use App\Models\Madrasah;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class BoardFilterTest extends TestCase {
 use RefreshDatabase;
 public function test_board_filter_and_menu(): void {
  $this->seed(DatabaseSeeder::class);
  Madrasah::where('slug','hathazari-madrasah')->update(['board'=>'টেস্ট বোর্ড','verified'=>true]);
  cache()->forget('madrasah_boards');
  $this->get(route('madrasahs.index',['board'=>'টেস্ট বোর্ড']))->assertOk()->assertSee('টেস্ট বোর্ড');
  $this->get(route('home'))->assertOk()->assertSee('টেস্ট বোর্ড');
 }
}
