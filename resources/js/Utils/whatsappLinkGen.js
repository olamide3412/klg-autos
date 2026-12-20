export function normalizeNgPhone(phoneNumber = '2348000000000') {
    let digits = String(phoneNumber || '2348000000000').replace(/[^\d]/g, '');
    if (digits.startsWith('0') && digits.length === 11) {
        digits = '234' + digits.slice(1);
    }
    return digits || '2348000000000';
}

export function generateWhatappLink(phoneNumber = '2348000000000', message = '') {
    const cleanPhone = normalizeNgPhone(phoneNumber);
    const encodedMessage = encodeURIComponent(message || '');
    return encodedMessage
        ? `https://wa.me/${cleanPhone}?text=${encodedMessage}`
        : `https://wa.me/${cleanPhone}`;
}

export const generateWhatsAppLink = generateWhatappLink;
