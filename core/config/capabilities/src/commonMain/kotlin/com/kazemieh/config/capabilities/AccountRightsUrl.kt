package com.kazemieh.config.capabilities

/** The public page belongs to the installation, not the REST namespace. */
fun BackendProfile.accountRightsUrl(): String? {
    if (kind != BackendKind.WORDPRESS) return null
    val match = Regex("""(https?)://([a-zA-Z0-9.-]+)(?::([0-9]{1,5}))?(/[a-zA-Z0-9._/-]*)?""")
        .matchEntire(apiRoot) ?: return null
    val (scheme, host, port, path) = match.destructured
    if (allowedAuthHosts.none { it.equals(host, ignoreCase = true) }) return null
    if (scheme == "http" && host !in setOf("localhost", "127.0.0.1", "10.0.2.2")) return null
    if (port.isNotEmpty() && port.toInt() !in 1..65535) return null
    if ("//" in path || path.split('/').any { it == "." || it == ".." }) return null
    val installation = apiRoot.substringBefore("/wp-json/").trimEnd('/')
    return "$installation/?carmilla_account=privacy"
}
