<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Notification\NotificationServiceInterface;
use Illuminate\Console\Command;

class SendPickupReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laundry:send-pickup-reminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim reminder otomatis jika status selesai tapi belum diambil > 3 hari';

    protected NotificationServiceInterface $notificationService;

    /**
     * Create a new command instance.
     *
     * @param NotificationServiceInterface $notificationService
     */
    public function __construct(NotificationServiceInterface $notificationService)
    {
        parent::__construct();
        $this->notificationService = $notificationService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Memulai pencarian order yang belum diambil > 3 hari...');

        $threeDaysAgo = now()->subDays(3);

        // Find orders: status 'selesai' and finished_at is older than 3 days ago
        $orders = Order::where('status', 'selesai')
            ->where('finished_at', '<=', $threeDaysAgo)
            ->with('customer')
            ->get();

        $count = 0;
        foreach ($orders as $order) {
            $customer = $order->customer;
            if (!$customer) {
                continue;
            }

            $dateFinished = $order->finished_at?->format('d-m-Y') ?? '';
            $message = "Halo {$customer->name}, pakaian Anda dengan nomor invoice {$order->invoice_code} sudah selesai dicuci sejak tanggal {$dateFinished} namun belum diambil. Silakan segera mengambilnya di outlet kami. Terima kasih!";

            $this->notificationService->send($customer, $message);
            $this->info("Reminder dikirim untuk order: {$order->invoice_code} ke pelanggan: {$customer->name}");
            $count++;
        }

        $this->info("Selesai. Total reminder dikirim: {$count}");

        return 0;
    }
}
