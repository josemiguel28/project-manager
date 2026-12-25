<?php

namespace App\Modules\Clients\Livewire\Forms;

use App\Modules\Clients\Models\Client;
use Livewire\Form;

class ClientFormData extends Form
{
    public string $name = '';

    public string $company = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $notes = '';

    public bool $is_active = true;

    public function resetForCreate(): void
    {
        $this->reset();
        $this->is_active = true;
    }

    public function fillFromModel(Client $client): void
    {
        $this->name = $client->name;
        $this->company = $client->company ?? '';
        $this->email = $client->email ?? '';
        $this->phone = $client->phone ?? '';
        $this->address = $client->address ?? '';
        $this->notes = $client->notes ?? '';
        $this->is_active = $client->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del cliente es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
        ];
    }
}
