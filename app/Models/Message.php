<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Message extends Model
{
    protected $table = 'messages';

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'receiver_id',
        'from_user_id',
        'to_user_id',
        'body',
        'body_encrypted',
        'type',
        'file_disk',
        'file_path',
        'file_name',
        'file_mime',
    ];

    public function conversation() { return $this->belongsTo(Conversation::class); }
    public function sender() { return $this->belongsTo(User::class, 'sender_id'); }
    public function attachments() { return $this->hasMany(MessageAttachment::class); }

    public function bodyPlain(): ?string
    {
        if (!$this->body_encrypted) return null;
        try { return Crypt::decryptString($this->body_encrypted); }
        catch (\Throwable $e) { return null; }
    }

    public function getKindAttribute(): ?string { return $this->type; }
    public function setKindAttribute($value): void { $this->attributes['type'] = $value; }
}
