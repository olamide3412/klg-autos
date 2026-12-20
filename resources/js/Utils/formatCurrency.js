export function formatCurrency(value, decimals = 0) {
    if (value === undefined || value === null || value === '' || isNaN(value)) {
        return '0';
    }
    return new Intl.NumberFormat('en-NG', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(Number(value));
}

export function formatNGN(amount, includeDecimals = false) {
    if (amount === undefined || amount === null || amount === '' || isNaN(amount)) {
        return '₦0';
    }
    return '₦' + formatCurrency(amount, includeDecimals ? 2 : 0);
}

export function formatMileage(km) {
    if (km === undefined || km === null || km === '' || isNaN(km)) {
        return '—';
    }
    return formatCurrency(km, 0) + ' km';
}

export function conditionLabel(condition) {
    const map = {
        new: 'Brand New',
        foreign_used: 'Foreign Used',
        nigerian_used: 'Nigerian Used',
        any: 'Any Condition',
    };
    return map[condition] || condition || '—';
}

export function statusLabel(status) {
    const map = {
        available: 'Available',
        reserved: 'Reserved',
        sold: 'Sold',
    };
    return map[status] || status || '—';
}
