<?php

use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\StageOneDatabaseCase;

final class StorefrontTest extends StageOneDatabaseCase
{
    use FeatureTestTrait;

    public function testHomepageShowsPublishedRecordsAndLocalAssets(): void
    {
        $page = $this->get('/');
        $page->assertStatus(200);
        $page->assertSee('Gema Panggung Surabaya');
        $page->assertSee('Pasar Rasa Jatim');
        $page->assertSee('Konser &amp; Pertunjukan');
        foreach (['branding/logo.svg', 'branding/favicon.svg', 'hero/tiketin-hero.webp', 'hero/tiketin-hero-mobile.webp', 'categories/komunitas.svg', 'illustrations/e-ticket.svg'] as $asset) {
            $page->assertSee('assets/images/' . $asset);
            self::assertFileExists(FCPATH . 'assets/images/' . $asset);
        }
        foreach ($this->db->table('events')->select('poster, poster_alt')->get()->getResultArray() as $event) {
            self::assertStringContainsString($event['poster'], html_entity_decode($page->response()->getBody()));
            self::assertFileExists(FCPATH . $event['poster']);
            self::assertNotSame('', $event['poster_alt']);
        }
    }

    public function testVisibilityExcludesDraftArchivedEndedAndSoftDeletedEvents(): void
    {
        $events = $this->db->table('events');
        $events->where('slug', 'gema-panggung-surabaya')->update(['status' => 'draft']);
        $events->where('slug', 'pasar-rasa-jatim')->update(['status' => 'archived']);
        $events->where('slug', 'kelas-sains-cilik')->update(['deleted_at' => date('Y-m-d H:i:s')]);
        $events->where('slug', 'temu-sepeda-kota')->update(['event_date' => '2020-01-01']);

        $page = $this->get('/');
        $page->assertDontSee('Gema Panggung Surabaya');
        $page->assertDontSee('Pasar Rasa Jatim');
        $page->assertDontSee('Kelas Sains Cilik');
        $page->assertDontSee('Temu Sepeda Kota');
        $page->assertSee('Forum Kreator Digital');
    }

    #[DataProvider('queries')]
    public function testSearchTargetsNameVenueAndAddress(string $query, string $name): void
    {
        $page = $this->get('/events', ['q' => $query]);
        $page->assertOK();
        $page->assertSee('Hasil Pencarian');
        $page->assertSee($name);
        $page->assertDontSee('Temu Baca Taman');
    }

    public static function queries(): array
    {
        return [
            'name' => ['Kreator Digital', 'Forum Kreator Digital'],
            'venue' => ['Cak Durasim', 'Gema Panggung Surabaya'],
            'address' => ['Sultan Agung', 'Temu Sepeda Kota'],
        ];
    }

    public function testCategoryAndCombinedFilters(): void
    {
        $page = $this->get('/events', ['kategori' => 'festival-pameran']);
        $page->assertSee('Pasar Rasa Jatim');
        $page->assertSee('Pameran Rupa Pesisir');
        $page->assertDontSee('Forum Kreator Digital');

        $page = $this->get('/events', ['q' => 'Gresik', 'kategori' => 'festival-pameran']);
        $page->assertSee('Pameran Rupa Pesisir');
        $page->assertDontSee('Pasar Rasa Jatim');
        $page->assertSee('Gresik');
    }

    public function testInvalidFiltersAreIgnoredAndEmptySearchCanBeReset(): void
    {
        $page = $this->get('/events', ['q' => ['unexpected'], 'kategori' => ['unexpected']]);
        $page->assertOK();
        $page->assertSee('Gema Panggung Surabaya');
        $page = $this->get('/events', ['q' => str_repeat('a', 101), 'kategori' => 'unknown']);
        $page->assertSee('Gema Panggung Surabaya');
        $page = $this->get('/events', ['q' => 'tidak-cocok-%-xyz']);
        $page->assertSee('Event tidak ditemukan');
        $page->assertSee('Lihat Semua Event');
    }

    public function testPriceAndAvailabilityUseOnlyInStockOnSaleTickets(): void
    {
        $eventId = $this->event()['id'];
        $tickets = $this->db->table('ticket_categories');
        $tickets->where(['event_id' => $eventId, 'ticket_name' => 'Reguler'])
            ->update(['price' => 100, 'quota' => 0]);
        $tickets->where(['event_id' => $eventId, 'ticket_name' => 'Prioritas'])
            ->update(['price' => 187654.50, 'quota' => 23, 'reserved_qty' => 2, 'sold_qty' => 1]);
        $page = $this->get('/events', ['q' => 'Gema Panggung']);
        $page->assertSee('Rp 187.654,50');
        $page->assertSee('20 tiket tersedia');
        $page->assertDontSee('Rp 100');

        $tickets->where(['event_id' => $eventId, 'ticket_name' => 'Prioritas'])->update(['reserved_qty' => 22]);
        $page = $this->get('/events', ['q' => 'Gema Panggung']);
        $page->assertSee('Kuota habis');
        $page->assertDontSee('187.654');

        $page = $this->get('/');
        $page->assertSee('Segera dibuka');
        $page->assertSee('Penjualan berakhir');
        $page->assertSee('Gratis');
    }

    public function testEventTextIsEscapedAndMissingPosterUsesCategoryFallback(): void
    {
        $this->db->table('events')->where('slug', 'gema-panggung-surabaya')->update([
            'event_name' => '<img src=x onerror=alert(1)>',
            'poster' => 'assets/images/events/belum-ada.webp',
        ]);

        $page = $this->get('/');
        $body = $page->response()->getBody();
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $body);
        self::assertStringNotContainsString('<img src=x onerror=alert(1)>', $body);
        self::assertStringNotContainsString('belum-ada.webp', $body);
        self::assertStringContainsString('assets/images/placeholders/konser-pertunjukan.svg', html_entity_decode($body));
    }
}
