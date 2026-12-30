package com.kazemieh.shop

import com.kazemieh.config.capabilities.BuildIdentity
import kotlin.test.Test
import kotlin.test.assertEquals

class AndroidIdentityTest {
    @Test fun buildsPreserveEveryPublishedVariantIdentity() {
        for (sku in listOf("carmila", "atris", "chronos", "academy", "psych", "wp")) {
            val suffix = if (sku == "carmila") "" else sku
            val id = if (suffix.isEmpty()) "com.kazemieh.shop" else "com.kazemieh.shop.$suffix"
            val version = if (suffix.isEmpty()) "1.0" else "1.0-$suffix"
            assertEquals(BuildIdentity(id, version, 1), androidProductConfig(sku, "").spec.buildIdentity)
        }
    }
}
