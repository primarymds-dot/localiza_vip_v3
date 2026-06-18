#!/usr/bin/env python3
import json, re, urllib.request, tempfile
from pathlib import Path
from urllib.parse import urlparse

URL = "https://raw.githubusercontent.com/DataCube/consultasdeveiculos-sdk-python/main/spec/Consultas%20-%20V2.10.2.83.postman_collection.json"
TERMS = ["score", "protesto", "processo", "antecedente", "cadastral", "vinculo", "telefone", "situacao"]
MODULES = [
    ("Score", [r"score", r"scoring", r"cr[eé]dito"], [r"protesto"]),
    ("Protestos", [r"protesto"], []),
    ("Processos Judiciais", [r"processo", r"judicial"], [r"protesto"]),
    ("Antecedentes", [r"antecedent"], []),
    ("Dados Cadastrais", [r"dados?\s*cadastr", r"cadastral"], [r"situa", r"vinculo", r"vínculo"]),
    ("Vínculos Empresariais", [r"vinculo", r"vínculo", r"empresarial", r"socio", r"sócio"], []),
    ("Situação Cadastral CPF", [r"situa.*cpf", r"cpf.*situa"], []),
    ("Situação Cadastral CNPJ", [r"situa.*cnpj", r"cnpj.*situa"], []),
    ("Localização por Telefone", [r"telefone", r"localiza.*tel"], []),
]

def walk(items, folder=""):
    for it in items or []:
        name = it.get("name", "")
        path = f"{folder}/{name}".strip("/")
        if "item" in it:
            yield from walk(it["item"], path)
            continue
        yield path, name, it.get("request") or {}, it.get("response") or []

def raw_url(req):
    u = req.get("url")
    return u.get("raw", "") if isinstance(u, dict) else (u or "")

def body_keys(req):
    body = req.get("body") or {}
    if body.get("mode") != "urlencoded":
        return []
    out = []
    for row in body.get("urlencoded") or []:
        if row.get("disabled"):
            continue
        k = row.get("key")
        if k:
            out.append(k)
    return out

def example_body(responses):
    for r in responses or []:
        b = r.get("body")
        if b:
            return b[:1500]
    return None

def score_mod(name, path, patterns, anti):
    text = f"{name} {path}".lower()
    s = 0
    for p in patterns:
        if re.search(p, text, re.I):
            s += 10
    for a in anti:
        if re.search(a, text, re.I):
            s -= 8
    return s

dest = Path(tempfile.gettempdir()) / "datacube-spec.json"
urllib.request.urlretrieve(URL, dest)
data = json.loads(dest.read_text(encoding="utf-8"))
recs = []
for folder, name, req, responses in walk(data.get("item")):
    blob = f"{folder} {name} {raw_url(req)}".lower()
    if not any(t in blob for t in TERMS):
        continue
    recs.append({
        "folder": folder,
        "name": name,
        "method": (req.get("method") or "").upper(),
        "url": raw_url(req),
        "path": urlparse(raw_url(req).replace("{{", "").replace("}}", "")).path if raw_url(req) else "",
        "body_keys": body_keys(req),
        "example_response": example_body(responses),
    })

report = {"base_samples": list({r["url"] for r in recs})[:5], "modules": {}}
for mod_name, patterns, anti in MODULES:
    ranked = sorted(recs, key=lambda r: score_mod(r["name"], r["folder"], patterns, anti), reverse=True)
    ranked = [r for r in ranked if score_mod(r["name"], r["folder"], patterns, anti) > 0]
    report["modules"][mod_name] = {
        "primary": ranked[0] if ranked else None,
        "alternatives": ranked[1:4] if len(ranked) > 1 else [],
        "all_matches": len(ranked),
    }

print(json.dumps(report, ensure_ascii=False, indent=2))
