<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MosquePartnership extends Model {
    protected $fillable = ['sender_mosque_id', 'receiver_mosque_id', 'status'];
    public function sender() { return $this->belongsTo(Mosque::class, 'sender_mosque_id'); }
    public function receiver() { return $this->belongsTo(Mosque::class, 'receiver_mosque_id'); }
}