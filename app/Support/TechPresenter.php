<?php

namespace App\Support;

use App\Models\TechInvoice;
use App\Models\TechProject;

/** JSON Rinova Tech untuk API mobile (W6.2). */
final class TechPresenter
{
    public static function project(TechProject $p, bool $detail = false): array
    {
        $base = [
            'id'             => (int) $p->id,
            'number'         => $p->number,
            'title'          => $p->title,
            'status'         => $p->status,
            'status_label'   => $p->statusLabel(),
            'progress'       => (int) $p->progress,
            'contract_value' => (int) $p->contract_value,
            'paid_total'     => $p->paidTotal(),
            'start_date'     => $p->start_date?->toDateString(),
            'due_date'       => $p->due_date?->toDateString(),
            'completed_at'   => $p->completed_at?->toIso8601String(),
            'unpaid_count'   => $p->invoices()->where('status', 'unpaid')->count(),
        ];

        if (! $detail) {
            return $base;
        }

        return $base + [
            'quotation'  => $p->quotation ? ['number' => $p->quotation->number, 'url' => $p->quotation->publicUrl()] : null,
            'milestones' => $p->milestones->map(fn($m) => [
                'id' => (int) $m->id, 'title' => $m->title, 'status' => $m->status, 'status_label' => $m->statusLabel(),
                'due_date' => $m->due_date?->toDateString(), 'done_at' => $m->done_at?->toIso8601String(),
            ])->values(),
            'updates'    => $p->updates()->where('visible_to_client', true)->limit(30)->get()->map(fn($u) => [
                'id' => (int) $u->id, 'body' => $u->body, 'author' => $u->user?->name, 'created_at' => $u->created_at?->toIso8601String(),
            ])->values(),
            'invoices'   => $p->invoices->map(fn($i) => self::invoice($i))->values(),
        ];
    }

    public static function invoice(TechInvoice $i): array
    {
        return [
            'id'           => (int) $i->id,
            'number'       => $i->number,
            'type'         => $i->type,
            'type_label'   => $i->typeLabel(),
            'title'        => $i->title,
            'amount'       => (int) $i->amount,
            'amount_label' => Money::format((int) $i->amount),
            'status'       => $i->status,
            'status_label' => $i->statusLabel(),
            'is_overdue'   => $i->isOverdue(),
            'due_date'     => $i->due_date?->toDateString(),
            'paid_at'      => $i->paid_at?->toIso8601String(),
            'can_pay'      => $i->status === 'unpaid',
        ];
    }
}