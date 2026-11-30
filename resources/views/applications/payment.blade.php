@extends('layouts.main')

@section('header-title')
    Оплата бронирования
@endsection

@section('content')

<div class="main-container">
    <div class="payment-container">
        <h1 class="payment-title">Оплата картой</h1>

        <div class="payment-card">
            <h2>{{ $bed->room->title }} (Место №{{ $bed->number }})</h2>
            <p class="payment-dates">
                Даты: с {{ \Carbon\Carbon::parse($check_in)->format('d.m.Y') }} по {{ \Carbon\Carbon::parse($check_out)->format('d.m.Y') }}
            </p>

            <form action="{{ route('applications.payment.process') }}" method="POST">
                @csrf
                <input type="hidden" name="bed_id" value="{{ $bed->id }}">
                <input type="hidden" name="check_in" value="{{ $check_in }}">
                <input type="hidden" name="check_out" value="{{ $check_out }}">

                <div class="form-group">
                    <label for="card_number">Номер карты</label>
                    <input type="text" name="card_number" id="card_number" placeholder="0000 0000 0000 0000" required maxlength="19" inputmode="numeric">
                </div>
                
                <div class="form-group">
                    <label for="card_expiry">Срок действия</label>
                    <input type="text" name="card_expiry" id="card_expiry" placeholder="ММ/ГГ" required maxlength="5" inputmode="numeric">
                </div>
                
                <div class="form-group">
                    <label for="card_cvc">CVC</label>
                    <input type="password" name="card_cvc" id="card_cvc" placeholder="***" required maxlength="3" inputmode="numeric">
                </div>

                <button type="submit" class="btn-book">Оплатить</button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cardNumberInput = document.getElementById('card_number');
    const cardExpiryInput = document.getElementById('card_expiry');
    const cardCvcInput = document.getElementById('card_cvc');

    if (cardNumberInput) {
        cardNumberInput.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            value = value.substring(0, 16);
            let formattedValue = value.match(/.{1,4}/g);
            if (formattedValue) {
                this.value = formattedValue.join(' ');
            } else {
                this.value = '';
            }
        });
    }

    if (cardExpiryInput) {
        cardExpiryInput.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            
            if (value.length === 1 && value > 1) {
                value = '0' + value;
            }
            
            value = value.substring(0, 4);
            
            if (value.length > 2) {
                this.value = value.substring(0, 2) + '/' + value.substring(2, 4);
            } else {
                this.value = value;
            }
        });

        cardExpiryInput.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value.length === 3 && this.value.includes('/')) {
                this.value = this.value.substring(0, 2);
                e.preventDefault();
            }
        });
    }

    if (cardCvcInput) {
        cardCvcInput.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').substring(0, 3);
        });
    }
});
</script>

@endsection