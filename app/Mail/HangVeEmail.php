<?php

namespace App\Mail;

use App\Models\SanPham;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HangVeEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $sanpham;

    /**
     * Create a new message instance.
     */
    public function __construct(SanPham $sp)
    {
        $this->sanpham = $sp;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sản phẩm bạn chờ đã có hàng tại '.config('app.name', 'Laravel'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $urlSanPham = $this->sanpham->LoaiSanPham
            ? route('frontend.sanpham.chitiet', [$this->sanpham->LoaiSanPham->tenloai_slug, $this->sanpham->tensanpham_slug])
            : route('frontend.sanpham');

        return new Content(
            markdown: 'emails.hangve',
            with: [
                'sanpham' => $this->sanpham,
                'urlSanPham' => $urlSanPham,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
