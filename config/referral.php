<?php

return [
    /*
    | Reward cashback (Rp) per siswa valid (sudah bayar formulir pendaftaran).
    | Diberikan ke referrer saat referred user menyelesaikan pembayaran formulir.
    */
    'reward_cashback_per_valid_student' => (int) (env('REFERRAL_REWARD_CASHBACK_VALID', 100000)),

    /*
    | Expiry bulan untuk reward cashback valid student.
    */
    'reward_cashback_expiry_months' => (int) (env('REFERRAL_REWARD_CASHBACK_EXPIRY_MONTHS', 6)),
];
