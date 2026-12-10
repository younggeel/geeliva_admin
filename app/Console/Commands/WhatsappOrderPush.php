<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class WhatsappOrderPush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:whatsapp-order-push';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Executes whatsappOrderPush.js (sends new orders to the store on WhatsApp via the MacroDroid phone)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $node_path = env('NODE_PATH', '');

        if (! empty($node_path)) {

            // The script reads its webhook URL from the environment (kept out of git).
            putenv('MACRODROID_WEBHOOK_BASE=' . env('MACRODROID_WEBHOOK_BASE', ''));

            $command = $node_path . ' --max-old-space-size=1024 ' . storage_path('app/firebase/whatsappOrderPush.js');
            \Log::info("Running command: " . $command);
            $output = shell_exec($command . " 2>&1");

            \Log::info('WhatsApp Order Push Output: ' . $output);

            $this->info('WhatsApp Order Push process executed.');
        } else {
            \Log::info('WhatsApp Order Push Output: Node path is not defined');
        }
    }
}
