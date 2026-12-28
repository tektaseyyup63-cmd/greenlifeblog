@extends('layouts.app')
@section('title', 'Bülten aboneleri — GreenLife')
@section('content')
<section class="admin-page"><div class="wrap"><div class="admin-heading"><div><p class="eyebrow">GREENLIFE CONTROL</p><h1>Bülten aboneleri</h1><p>Doğrulanmış ve doğrulama bekleyen e-posta kayıtları.</p></div></div><div class="table-scroll"><table class="newsletter-table"><thead><tr><th>E-posta</th><th>Durum</th><th>Kayıt</th><th>Doğrulama</th></tr></thead><tbody>@forelse($subscriptions as $subscription)<tr><td>{{ $subscription->email }}</td><td>{{ match($subscription->status) { 'subscribed' => 'Abone', 'unsubscribed' => 'Abonelikten çıktı', default => 'Doğrulama bekliyor' } }}</td><td>{{ $subscription->created_at?->format('d.m.Y H:i') }}</td><td>{{ $subscription->verified_at?->format('d.m.Y H:i') ?? '—' }}</td></tr>@empty<tr><td colspan="4">Henüz bülten kaydı yok.</td></tr>@endforelse</tbody></table></div>{{ $subscriptions->links() }}</div></section>
@endsection
