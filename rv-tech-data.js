/* Biscuit's Pit Crew (RV Tech Finder) data. STAGING ONLY - not on the live site yet.
   Fields follow Campfire's plan, section 4, plus hidden lat/lng (OK'd by Campfire Dec 9).
   Unknown stays empty (null); never guessed.
   Shop listings from OpenStreetMap: (c) OpenStreetMap contributors, data under the ODbL
   (https://www.openstreetmap.org/copyright). */
window.BISCUIT_RV_TECH_DATA = {
  TECHS: [
    {
      name: "Broken Tree RV LLC (Joel Byers)",
      group: "mobile",              /* "mobile" = Group A mobile RV tech, "shop" = Group B shop / service center */
      phone: "(770) 540-4378",
      town: "Gatlinburg",
      state: "TN",
      serviceArea: "Gatlinburg / Sevier County, TN area",
      emergency: "unknown",         /* "yes" | "no" | "unknown" (unknown shows no badge) */
      certifications: null,
      website: null,
      source: "Jeffrey, hand-verified seed listing (Dec 9, 2026)",
      lat: null,                    /* hidden map spot for distance sorting (Campfire OK'd Dec 9); waiting on coordinates */
      lng: null
    }
  ]
};
