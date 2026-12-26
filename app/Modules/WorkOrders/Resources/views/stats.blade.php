<section aria-label="Resumen de Parker's Job Store" class="grid grid-cols-2 gap-4 lg:grid-cols-4">

    <x-ui.kpi-card
        label="Cobrado este mes"
        :value="'$'.number_format($this->metrics['total_billed_month'], 2)"
        :hint="ucfirst(now()->translatedFormat('F')).' '.now()->year"
        tone="emerald"
    />

    <x-ui.kpi-card
        label="Cobrado este año"
        :value="'$'.number_format($this->metrics['total_billed_year'], 2)"
        :hint="'Acumulado '.now()->year"
        tone="neutral"
    />

    <x-ui.kpi-card
        label="Completadas este mes"
        :value="$this->metrics['completed_this_month']"
        hint="Órdenes finalizadas"
        tone="amber"
    />

    <x-ui.kpi-card
        label="Activas"
        :value="$this->metrics['pending_count']"
        hint="Pendientes o en progreso"
        tone="rose"
    />

</section>
