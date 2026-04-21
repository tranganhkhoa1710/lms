<?php
/**
 * RegistrationDecorator - Base Decorator
 * Lớp cơ sở cho các decorators, wrap một CourseNotifier
 */
abstract class RegistrationDecorator implements CourseNotifier {
    protected $wrapper; // CourseNotifier được wrap
    protected $channels = [];

    public function __construct(CourseNotifier $notifier) {
        $this->wrapper = $notifier;
        $this->channels = $this->wrapper->getChannels();
    }

    /**
     * Gửi através base notifier + thêm custom behavior
     */
    public function send(array $message): array {
        // Gọi notifier được wrap
        $result = $this->wrapper->send($message);
        
        // Thêm custom behavior từ concrete decorator
        $decoratedResult = $this->addDecoratorBehavior($message, $result);

        return $decoratedResult;
    }

    /**
     * Concrete decorator sẽ override method này
     */
    abstract protected function addDecoratorBehavior(array $message, array $baseResult): array;

    public function getChannels(): array {
        return $this->channels;
    }

    /**
     * Thêm channel mới
     */
    protected function addChannel(string $channel): void {
        if (!in_array($channel, $this->channels)) {
            $this->channels[] = $channel;
        }
    }
}
