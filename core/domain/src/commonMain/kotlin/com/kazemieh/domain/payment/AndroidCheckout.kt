package com.kazemieh.domain.payment

/** Use only server-provided classifications. Never infer eligibility from titles or variant options. */
fun androidCheckoutDenial(
    kinds: List<String?>,
    channel: DistributionChannel,
    provider: PaymentProviderKind,
): String? {
    if (channel != DistributionChannel.ANDROID_PLAY && channel != DistributionChannel.ANDROID_DIRECT) return null
    val items = kinds.mapIndexed { index, raw ->
        val kind = when (raw?.trim()?.lowercase()) {
            "physical" -> PaymentItemKind.PHYSICAL
            "live_1to1_no_replay" -> PaymentItemKind.LIVE
            else -> {
                val parsed = PaymentItemKind.normalize(raw)
                // Older servers omit itemKind. Their physical default is only valid for direct distribution.
                if (channel == DistributionChannel.ANDROID_PLAY && parsed != PaymentItemKind.DIGITAL) {
                    return "نوع کالا یا شرایط خدمت برای پرداخت در این نسخه تأیید نشده است."
                }
                parsed
            }
        }
        PaymentPolicyItem(index.toLong(), "", kind)
    }
    val decision = PaymentPolicyRouter.evaluate(items, channel, provider)
    return if (decision.allowed) null else decision.deniedReason ?: "روش پرداخت برای این سبد مجاز نیست."
}
