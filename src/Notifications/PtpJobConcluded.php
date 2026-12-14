<?php

namespace Biigle\Modules\Ptp\Notifications;

use Biigle\Volume;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies the user when the PTP conversion has finished successfully.
 *
 * The creation and display of the patch images may still be in progress, after the notification has been sent.
 */
class PtpJobConcluded extends Notification
{
    /**
     * The volume name for which the PTP job was running.
     */
    protected string $volumeName;

    /**
     * The volume ID for which the PTP job was running.
     */
    protected int $volumeId;

    /**
     * Create a new notification instance.
     *
     * @param $volume In which volume PTP was run
     *
     * @return void
     */
    public function __construct(Volume $volume)
    {
        $this->volumeName = $volume->name;
        $this->volumeId = $volume->id;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $settings = config('ptp.notifications.default_settings');

        if (config('ptp.notifications.allow_user_settings') === true) {
            $settings = $notifiable->getSettings('ptp_notifications', $settings);
        }

        if ($settings === 'web') {
            return ['database'];
        }

        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $message = (new MailMessage)
            ->subject('Magic SAM point conversion finished')
            ->line("The Magic SAM point conversion for volume $this->volumeName has concluded successfully. The generated polygon proposals are ready for review. Note that some preview images may still be generating.");


        if (config('app.url')) {
            $message = $message->action('Review the PTP proposals', route('volumes-ptp', $this->volumeId));
        }

        return $message;
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $array = [
            'title' => 'Magic SAM point conversion finished',
            'message' => "The Magic SAM point conversion for volume $this->volumeName has concluded successfully. The generated polygon proposals are ready for review. Note that some preview images may still be generating.",
            'action' => 'Review the PTP proposals',
            'actionLink' => route('volumes-ptp', $this->volumeId),
        ];


        return $array;
    }
}
