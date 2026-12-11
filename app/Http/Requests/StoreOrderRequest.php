<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ruta e deja protejată de middleware-ul `auth`
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s()-]{6,20}$/'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,card'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Scrie numele persoanei care primește comanda.',
            'phone.required' => 'Scrie un număr de telefon, ca să te putem suna.',
            'phone.regex' => 'Numărul de telefon nu este valid (de exemplu 069123456).',
            'address.required' => 'Scrie adresa de livrare.',
            'city.required' => 'Scrie orașul.',
            'payment_method.required' => 'Alege metoda de plată.',
            'payment_method.in' => 'Metoda de plată aleasă nu este validă.',
            'comment.max' => 'Comentariul poate avea cel mult 1 000 de caractere.',
        ];
    }
}
