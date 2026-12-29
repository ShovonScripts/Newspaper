const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

export function toBnDigits(value) {
    return String(value ?? '').replace(/\d/g, (digit) => BN_DIGITS[Number(digit)]);
}
