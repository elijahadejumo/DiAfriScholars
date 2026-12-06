#!/usr/bin/env python3
"""
Build the dotted world and Africa maps used on the site.

Input:  Natural Earth 1:50m Admin 0 countries GeoJSON (public domain),
        https://github.com/nvkelso/natural-earth-vector/blob/master/geojson/ne_50m_admin_0_countries.geojson
Output: Modules/Catalog/resources/data/dot-maps.json

Each map is a hex grid of dots in an equirectangular projection. Dots are
grouped by ISO 3166-1 alpha-2 code into one SVG path per country ("M x y h0"
segments drawn with round caps), so the site can colour any country from data.

Usage:
    python3 -I tools/maps/build_dot_maps.py path/to/ne_50m_admin_0_countries.geojson \
        Modules/Catalog/resources/data/dot-maps.json

Standard library only.
"""

import json
import math
import sys

MAPS = {
    # name: (lon_min, lon_max, lat_min, lat_max, step in degrees)
    "world": (-170.0, 190.0, -56.0, 78.0, 2.4),
    "africa": (-26.0, 59.0, -35.5, 38.5, 1.2),
}

UNKNOWN = "_"  # land with no ISO code (e.g. disputed areas): drawn, never highlighted


def rings_of(geometry):
    if geometry["type"] == "Polygon":
        yield geometry["coordinates"]
    elif geometry["type"] == "MultiPolygon":
        yield from geometry["coordinates"]


def inside_ring(x, y, ring):
    hit = False
    j = len(ring) - 1
    for i in range(len(ring)):
        xi, yi = ring[i][0], ring[i][1]
        xj, yj = ring[j][0], ring[j][1]
        if (yi > y) != (yj > y) and x < (xj - xi) * (y - yi) / (yj - yi) + xi:
            hit = not hit
        j = i
    return hit


def load(path):
    with open(path, encoding="utf-8") as fh:
        data = json.load(fh)

    countries = []
    for feature in data["features"]:
        props = feature["properties"]
        code = props.get("ISO_A2_EH") or props.get("ISO_A2") or ""
        code = code if len(code) == 2 and code.isalpha() else UNKNOWN
        polygons = []
        for poly in rings_of(feature["geometry"]):
            outer = poly[0]
            xs = [p[0] for p in outer]
            ys = [p[1] for p in outer]
            polygons.append(((min(xs), min(ys), max(xs), max(ys)), poly))
        countries.append({
            "code": code,
            "label": (props.get("LABEL_X"), props.get("LABEL_Y")),
            "continent": props.get("CONTINENT"),
            "polygons": polygons,
        })
    return countries


def country_at(lon, lat, countries):
    for c in countries:
        for (x0, y0, x1, y1), poly in c["polygons"]:
            if x0 <= lon <= x1 and y0 <= lat <= y1 and inside_ring(lon, lat, poly[0]):
                if not any(inside_ring(lon, lat, hole) for hole in poly[1:]):
                    return c["code"]
    return None


def build(countries, lon_min, lon_max, lat_min, lat_max, step):
    row_h = step * math.sqrt(3) / 2
    rows = int((lat_max - lat_min) / row_h) + 1
    cols = int((lon_max - lon_min) / step) + 1
    dots = {}

    def project(lon, lat):
        return round((lon - lon_min) / step, 1), round((lat_max - lat) / step, 1)

    for r in range(rows):
        lat = lat_max - r * row_h
        offset = step / 2 if r % 2 else 0
        for c in range(cols):
            lon = lon_min + c * step + offset
            code = country_at(((lon + 180) % 360) - 180, lat, countries)
            if code:
                dots.setdefault(code, []).append(project(lon, lat))

    labels = {}
    for c in countries:
        lx, ly = c["label"]
        if c["code"] == UNKNOWN or lx is None:
            continue
        if not (lon_min <= lx <= lon_max and lat_min <= ly <= lat_max):
            continue
        labels[c["code"]] = list(project(lx, ly))
        # Small African states (islands, enclaves) get at least one dot so they can be shown.
        if c["code"] not in dots and (c["continent"] == "Africa" or c["code"] in ("MU", "SC")):
            dots[c["code"]] = [project(lx, ly)]

    fmt = lambda v: ("%.1f" % v).rstrip("0").rstrip(".")
    paths = {
        code: "".join(f"M{fmt(x)} {fmt(y)}h0" for x, y in pts)
        for code, pts in sorted(dots.items())
    }
    return {
        "width": round((lon_max - lon_min) / step + 1, 1),
        "height": round((lat_max - lat_min) / step + 1, 1),
        "countries": paths,
        "labels": labels,
    }


def main(src, dest):
    countries = load(src)
    out = {"source": "Natural Earth 1:50m Admin 0 countries (public domain)"}
    for name, bounds in MAPS.items():
        out[name] = build(countries, *bounds)
        n = sum(p.count("M") for p in out[name]["countries"].values())
        print(f"{name}: {n} dots, {len(out[name]['countries'])} areas")
    with open(dest, "w", encoding="utf-8") as fh:
        json.dump(out, fh, separators=(",", ":"))


if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
