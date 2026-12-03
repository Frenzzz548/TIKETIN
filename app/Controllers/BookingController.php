<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Services\Accounts;
use App\Services\BookingLedger;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TransactionRead;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class BookingController extends BaseController
{
    protected $helpers = ['url'];

    public function select(string $slug)
    {
        $actor = (new Accounts())->actor();
        if ($actor && $actor['role_name'] !== 'customer') {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden'));
        }
        try {
            $service = new BookingService();
            $event = $this->event($slug);
            $selection = $service->selection($this->request->getPost('quantity'));
            $service->quote($event, $selection);
            session()->set('checkout_selection', ['slug' => $slug, 'tickets' => $selection]);
        } catch (DomainException $error) {
            return redirect()->to(site_url("events/$slug#pilih-tiket"))->with('error', $error->getMessage());
        }

        return redirect()->to(site_url($actor ? "customer/checkout/$slug" : 'login'));
    }

    public function checkout(string $slug)
    {
        $event = $this->event($slug);
        $selection = session()->get('checkout_selection');
        if (!is_array($selection) || $selection['slug'] !== $slug) {
            return redirect()->to(site_url("events/$slug#pilih-tiket"))->with('error', 'Pilih tiket untuk melanjutkan.');
        }
        $actor = $this->actor();
        try {
            $quote = (new BookingService())->quote($event, $selection['tickets']);
            if ($quote['total'] !== '0.00') {
                config('Payment')->mode();
            }
        } catch (DomainException $error) {
            return redirect()->to(site_url("events/$slug#pilih-tiket"))->with('error', $error->getMessage());
        }
        $key = bin2hex(random_bytes(16));
        $quotes = (array) session()->get('checkout_quotes');
        $quotes[$key] = ['actor' => (int) $actor['id'], 'event' => (int) $event['id'], 'slug' => $slug,
            'tickets' => $selection['tickets'], 'prices' => $quote['prices'], 'until' => time() + 3600];
        session()->set('checkout_quotes', array_slice($quotes, -8, null, true));

        return $this->render('checkout', 'Checkout', $actor, compact('event', 'quote', 'key'));
    }

    public function create()
    {
        $key = $this->request->getPost('checkout_key');
        $actor = $this->actor();
        $quote = is_string($key) ? (session()->get('checkout_quotes')[$key] ?? null) : null;
        if (!$quote || $quote['actor'] !== (int) $actor['id'] || $quote['until'] < time()) {
            return redirect()->to(site_url('events'))->with('error', 'Sesi penawaran berakhir. Pilih tiket kembali.');
        }
        try {
            $booking = (new BookingService())->book($actor, $quote['event'], $key, $quote['tickets'], $quote['prices'], $this->request->getPost('attendees'));
        } catch (DomainException $error) {
            return redirect()->to(site_url('customer/checkout/' . $quote['slug']))->with('error', $error->getMessage());
        }

        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']));
    }

    public function index()
    {
        return $this->history(false);
    }

    public function payments()
    {
        return $this->history(true);
    }

    private function history(bool $payments)
    {
        $actor = $this->actor();
        $read = new TransactionRead($actor);
        $filters = [];
        foreach (['q','status','provider','date','event','page'] as $field) {
            $input = $this->request->getGet($field);
            $filters[$field] = is_string($input) && preg_match('/\A[^\p{C}]{0,100}\z/uD', $input) ? trim($input) : '';
        }
        $events = $read->scope()->select('events.id, events.event_name')->distinct()->orderBy('events.event_name')->get()->getResultArray();

        return $this->render('history', $payments ? 'Pembayaran' : 'Pemesanan', $actor,
            $read->history($filters, $payments) + compact('filters', 'payments', 'events'));
    }

    public function show(string $code)
    {
        return $this->detail($code, false);
    }

    public function paymentPage(string $code)
    {
        return $this->detail($code, true);
    }

    private function detail(string $code, bool $paymentPage)
    {
        $actor = $this->actor();
        $read = new TransactionRead($actor);
        $booking = $read->one($code);
        $service = new PaymentService();
        $ledger = new BookingLedger();
        $id = (int) $booking['id'];
        $attempts = $read->attempts($id);
        $open = $booking['status'] === 'pending' && $booking['request_key'] && !$booking['close_intent'] && $booking['expired_at'] > $ledger->stamp();
        $audit = $actor['role_name'] === 'admin' ? db_connect()->table('activity_logs')
            ->select('activity, created_at')->where('description', "bookings.id=$id")->orderBy('id','DESC')->get(12)->getResultArray() : [];

        return $this->render('detail', $paymentPage ? 'Pembayaran' : 'Detail Pemesanan', $actor, compact('booking', 'attempts', 'paymentPage', 'open', 'audit')
            + ['items' => $service->items($id), 'participants' => $read->participants($id), 'now' => $ledger->now()->getTimestamp()]);
    }

    public function receipt(string $code)
    {
        $actor = $this->actor();
        $read = new TransactionRead($actor);
        $booking = $read->one($code);
        $paid = array_values(array_filter($read->attempts((int) $booking['id']), static fn ($row) => $row['payment_status'] === 'paid'));
        if ($booking['status'] !== 'paid' || !$paid) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->render('receipt', 'Bukti Transaksi', $actor, [
            'booking' => $booking, 'payment' => $paid[0], 'items' => (new PaymentService())->items((int) $booking['id']),
        ]);
    }

    public function initiate(string $code)
    {
        $method = $this->request->getPost('method');
        $fallback = $this->request->getPost('use_simulation') === '1';

        return $this->action($code, static function ($service, $actor, $booking) use ($method, $fallback) {
            $service->initiate($actor, (int) $booking['id'], is_string($method) ? $method : '', $fallback);

            return 'Status percobaan pembayaran diperbarui.';
        });
    }

    public function simulate(string $code, int $id, string $result)
    {
        return $this->action($code, static function ($service, $actor, $booking) use ($id, $result) {
            $status = $service->simulate($actor, (int) $booking['id'], $id, $result === 'success');

            return $status === 'paid' ? 'Pembayaran simulasi terverifikasi.' : 'Percobaan simulasi gagal. Gunakan percobaan baru sebelum batas waktu.';
        });
    }

    public function cancel(string $code)
    {
        return $this->action($code, static function ($service, $actor, $booking) {
            if ($booking['status'] === 'paid') {
                throw new DomainException('Pemesanan lunas tetap tersimpan.');
            }
            $status = $service->close((int) $booking['id'], 'cancelled', $actor);

            return $status === 'pending' ? 'Penutupan pembayaran masih diperiksa. Reservasi ditahan.' : TransactionRead::BOOKING_STATES[$status];
        });
    }

    public function refresh(string $code)
    {
        return $this->action($code, static function ($service, $actor, $booking, $read) {
            $attempts = $read->attempts((int) $booking['id']);
            if ($booking['status'] === 'pending' && $booking['expired_at'] <= (new BookingLedger())->stamp()) {
                $status = $service->close((int) $booking['id'], 'expired', $actor);
                return $status === 'pending' ? 'Rekonsiliasi masih berlangsung. Reservasi ditahan.' : TransactionRead::BOOKING_STATES[$status];
            }
            if ($attempts && $attempts[0]['provider'] === 'midtrans') {
                $service->refresh($attempts[0], (int) $actor['id']);
            }

            return 'Status diperiksa. Lihat hasil terbaru di halaman ini.';
        });
    }

    public function adminPayment(int $id)
    {
        $actor = $this->actor();
        $payment = (new TransactionRead($actor))->payment($id);
        $logs = db_connect()->table('payment_logs')->select('payload, received_at, signature_valid')->where('payment_id',$id)
            ->orderBy('id','DESC')->get(20)->getResultArray();

        return $this->render('admin_payment', 'Detail Pembayaran', $actor, compact('payment','logs'));
    }

    public function adminRefresh(int $id)
    {
        $actor = $this->actor();
        $payment = (new TransactionRead($actor))->payment($id);
        (new PaymentService())->refresh($payment, (int) $actor['id']);

        return redirect()->to(site_url("admin/payments/$id"))->with('message', 'Pemeriksaan status selesai. Lihat hasil rekonsiliasi.');
    }

    public function adminExpire(string $code)
    {
        $actor = $this->actor();
        $booking = (new TransactionRead($actor))->one($code);
        (new PaymentService())->close((int) $booking['id'], 'expired', operatorId: (int) $actor['id']);

        return redirect()->to(site_url("admin/bookings/$code"))->with('message', 'Kedaluwarsa diperiksa.');
    }

    private function action(string $code, callable $change)
    {
        $actor = $this->actor();
        $read = new TransactionRead($actor);
        $booking = $read->one($code);
        $redirect = redirect()->to(site_url("customer/bookings/$code/payment"));
        try {
            return $redirect->with('message', $change(new PaymentService(), $actor, $booking, $read));
        } catch (DomainException $error) {
            return $redirect->with('error', $error->getMessage());
        }
    }

    private function actor(): array
    {
        return (new Accounts())->actor() ?? throw PageNotFoundException::forPageNotFound();
    }

    private function event(string $slug): array
    {
        return (new EventModel())->detail($slug, (new BookingLedger())->now()) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function render(string $view, string $title, array $actor, array $data): string
    {
        return view("transactions/$view", $data + compact('title', 'actor') + ['year'=>date('Y')]);
    }
}
