<?php

namespace App\Imports;

use App\Models\SrmClient;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SrmClientImport implements ToCollection, WithHeadingRow, WithValidation
{
    public array $summary = ['added' => 0, 'updated' => 0, 'skipped' => 0];

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $city = trim((string) ($row['city'] ?? ''));

            if ($name === '' || $city === '') {
                $this->summary['skipped']++;
                continue;
            }

            $type = $this->normalizeType((string) ($row['type'] ?? 'Other'));
            $assignedUser = $this->resolveUser((string) ($row['assigned_user_email'] ?? ''));
            $coordinator = $this->resolveUser((string) ($row['coordinator_email'] ?? ''));

            $data = [
                'type' => $type,
                'town_area' => trim((string) ($row['town_area'] ?? '')),
                'address' => trim((string) ($row['address'] ?? '')),
                'principal_director' => trim((string) ($row['principal_director'] ?? '')),
                'contact_person' => trim((string) ($row['contact_person'] ?? '')),
                'mobile' => trim((string) ($row['mobile'] ?? '')),
                'email' => trim((string) ($row['email'] ?? '')),
                'student_strength' => $this->toInt((string) ($row['student_strength'] ?? '')),
                'assigned_user_id' => $assignedUser?->id,
                'coordinator_id' => $coordinator?->id,
                'products_interest' => trim((string) ($row['products_interest'] ?? '')),
                'notes' => trim((string) ($row['notes'] ?? '')),
            ];

            $existing = SrmClient::findByNameAndCity($name, $city);

            if ($existing) {
                $existing->update(array_merge(['name' => $name, 'city' => $city], $data));
                $this->summary['updated']++;
            } else {
                SrmClient::create(array_merge(['name' => $name, 'city' => $city], $data));
                $this->summary['added']++;
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'type' => 'sometimes|string|max:255',
            'mobile' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255',
        ];
    }

    public function getSummary(): array
    {
        return $this->summary;
    }

    private function normalizeType(string $type): string
    {
        $allowed = ['PU College', 'Degree College', 'Engineering College', 'School', 'NEET Coaching', 'JEE Coaching', 'Other'];
        return in_array($type, $allowed, true) ? $type : 'Other';
    }

    private function resolveUser(string $email): ?User
    {
        if ($email === '') {
            return null;
        }
        return User::where('email', trim($email))->first();
    }

    private function toInt(string $value): ?int
    {
        $value = trim($value);
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }
        return (int) $value;
    }
}