<?php
/**
 * NotificationFactory
 * Factory để tạo CourseNotifier với các decorators
 */
class NotificationFactory {
    
    /**
     * Tạo notifier với Email decorator
     */
    public static function createEmailNotifier(): CourseNotifier {
        $basic = new BasicRegistration();
        return new EmailDecorator($basic);
    }

    /**
     * Tạo notifier với SMS decorator
     */
    public static function createSMSNotifier(): CourseNotifier {
        $basic = new BasicRegistration();
        return new SMSDecorator($basic);
    }

    /**
     * Tạo notifier với Push decorator
     */
    public static function createPushNotifier(): CourseNotifier {
        $basic = new BasicRegistration();
        return new PushDecorator($basic);
    }

    /**
     * Tạo notifier với Email + SMS
     */
    public static function createEmailAndSMSNotifier(): CourseNotifier {
        $basic = new BasicRegistration();
        $withEmail = new EmailDecorator($basic);
        return new SMSDecorator($withEmail);
    }

    /**
     * Tạo notifier với Email + SMS + Push (toàn bộ)
     */
    public static function createFullNotifier(): CourseNotifier {
        $basic = new BasicRegistration();
        $withEmail = new EmailDecorator($basic);
        $withSMS = new SMSDecorator($withEmail);
        return new PushDecorator($withSMS);
    }

    /**
     * Tạo notifier tùy chỉnh theo yêu cầu
     */
    public static function createCustomNotifier(array $channels): CourseNotifier {
        $notifier = new BasicRegistration();

        foreach ($channels as $channel) {
            switch ($channel) {
                case 'email':
                    if (!($notifier instanceof EmailDecorator)) {
                        $notifier = new EmailDecorator($notifier);
                    }
                    break;
                case 'sms':
                    if (!($notifier instanceof SMSDecorator)) {
                        $notifier = new SMSDecorator($notifier);
                    }
                    break;
                case 'push':
                    if (!($notifier instanceof PushDecorator)) {
                        $notifier = new PushDecorator($notifier);
                    }
                    break;
            }
        }

        return $notifier;
    }
}
