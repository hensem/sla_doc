<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use PhpAmqpLib\Connection\AMQPSSLConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMQService
{
    protected string $host;

    protected int $port;

    protected string $user;

    protected string $password;

    protected string $vhost;

    protected string $queue;

    /**
     * RabbitMQWorkerService constructor.
     *
     * @param  string  $connectionKey  Use either 'payment' or 'service_worker'
     */
    public function __construct(string $connectionKey = 'service_worker', string $queue = 'default_queue')
    {
        $config = config("services.rabbitmq.$connectionKey");

        if (! $config) {
            throw new InvalidArgumentException("RabbitMQ config [$connectionKey] not found.");
        }

        $this->host = $config['host'];
        $this->port = $config['port'];
        $this->user = $config['user'];
        $this->password = $config['password'];
        $this->vhost = $config['vhost'];
        $this->queue = $queue;
    }

    public function doBackgroundJob(?string $queueName, array $payload): bool
    {
        return $this->sendToQueue($queueName, $payload);
    }

    public function doNormalJob(?string $queueName, array $payload): bool
    {
        return $this->sendToQueue($queueName, $payload);
    }

    protected function sendToQueue(?string $queueName, array $payload): bool
    {
        $sslOptions = [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ];

        $queue = $queueName ?? $this->queue;

        try {
            $connection = new AMQPSSLConnection(
                $this->host,
                $this->port,
                $this->user,
                $this->password,
                $this->vhost,
                $sslOptions
            );

            $channel = $connection->channel();
            $channel->queue_declare($queue, false, true, false, false);

            $msg = new AMQPMessage(json_encode($payload), [
                'delivery_mode' => 2,
                'message_id' => uniqid(),
            ]);

            $channel->basic_publish($msg, '', $queue);

            $channel->close();
            $connection->close();

            return true;
        } catch (\Exception $e) {
            Log::error('RabbitMQ job failed: '.$e->getMessage());

            return false;
        }
    }
}
