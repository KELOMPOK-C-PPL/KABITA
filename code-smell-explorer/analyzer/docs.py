"""Traceability tags for the main KABITA application flows."""

FLOWS = {
    "app\\Http\\Controllers\\GuestLaporanController": ("PELAPORAN", "Guest report submission and confirmation."),
    "app\\Http\\Controllers\\Warga\\LaporanController": ("PELAPORAN", "Citizen report creation, update, and status flows."),
    "app\\Http\\Controllers\\Admin\\VerifikasiController": ("VERIFIKASI", "Administrative report verification and follow-up."),
    "app\\Http\\Controllers\\PetaController": ("PETA", "Map view, report markers, filters, and geographic data."),
    "app\\Services\\KabupatenBandungService": ("WILAYAH", "Shared Kabupaten Bandung boundary and coordinate validation."),
    "app\\Models\\Laporan": ("PELAPORAN", "Report entity and persistence relationships."),
    "app\\Models\\User": ("AUTH", "User identity and authentication model."),
    "app\\Http\\Controllers\\Auth\\AuthController": ("AUTH", "Login, registration, and session handling."),
    "app\\Policies\\LaporanPolicy": ("AUTH", "Authorization rules for report actions."),
    "app\\Http\\Middleware\\RoleMiddleware": ("AUTH", "Role-based route access."),
    "app\\Http\\Controllers\\TransportasiController": ("TRANSPORTASI", "Public transport route search and detail flows."),
}


def tags_for(fqcn):
    flow = FLOWS.get(fqcn)
    if not flow:
        return [], {}
    tag, note = flow
    return [tag], {tag: note}
