#!/bin/bash
# Script de preuve WAF pour Relais Diaspora
# Teste les attaques (SQL injection, XSS) et les parcours légitimes

BASE_URL="http://localhost:8000"
OUTPUT_DIR="docs/securite/results"
mkdir -p "$OUTPUT_DIR"

echo "=== Tests WAF Relais Diaspora ===" | tee "$OUTPUT_DIR/waf-proof.log"
echo "Date: $(date)" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

# Test 1: SQL Injection
echo "Test 1: SQL Injection (SELECT * FROM users)" | tee -a "$OUTPUT_DIR/waf-proof.log"
curl -X POST "$BASE_URL/api/v1/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"'"'"' OR 1=1 --"}' \
  -w "\nHTTP Status: %{http_code}\n" \
  -o "$OUTPUT_DIR/sql-injection-response.json" \
  2>&1 | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

# Test 2: XSS
echo "Test 2: XSS (script tag)" | tee -a "$OUTPUT_DIR/waf-proof.log"
curl -X POST "$BASE_URL/api/v1/requests" \
  -H "Content-Type: application/json" \
  -d '{"description":"<script>alert(1)</script>"}' \
  -w "\nHTTP Status: %{http_code}\n" \
  -o "$OUTPUT_DIR/xss-response.json" \
  2>&1 | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

# Test 3: Parcours légitime - Health check
echo "Test 3: Parcours légitime - Health check" | tee -a "$OUTPUT_DIR/waf-proof.log"
curl -X GET "$BASE_URL/api/v1/health" \
  -w "\nHTTP Status: %{http_code}\n" \
  -o "$OUTPUT_DIR/health-response.json" \
  2>&1 | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

# Test 4: Parcours légitime - Home page
echo "Test 4: Parcours légitime - Home page" | tee -a "$OUTPUT_DIR/waf-proof.log"
curl -X GET "$BASE_URL/" \
  -w "\nHTTP Status: %{http_code}\n" \
  -o "$OUTPUT_DIR/home-response.html" \
  2>&1 | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

# Test 5: XSS dans paramètre URL
echo "Test 5: XSS dans paramètre URL" | tee -a "$OUTPUT_DIR/waf-proof.log"
curl -X GET "$BASE_URL/api/v1/requests?search=<script>alert(1)</script>" \
  -w "\nHTTP Status: %{http_code}\n" \
  -o "$OUTPUT_DIR/xss-url-response.json" \
  2>&1 | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

# Test 6: SQL Injection dans paramètre URL
echo "Test 6: SQL Injection dans paramètre URL" | tee -a "$OUTPUT_DIR/waf-proof.log"
curl -X GET "$BASE_URL/api/v1/requests?id=1 UNION SELECT 1,2,3--" \
  -w "\nHTTP Status: %{http_code}\n" \
  -o "$OUTPUT_DIR/sql-url-response.json" \
  2>&1 | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"

echo "=== Tests terminés ===" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "Résultats dans: $OUTPUT_DIR" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "Interprétation:" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "- Mode DetectionOnly: tous les tests renvoient 2xx/4xx/5xx (loggués dans WAF)" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "- Mode On (blocage): SQL injection et XSS doivent renvoyer 403" | tee -a "$OUTPUT_DIR/waf-proof.log"
echo "- Parcours légitimes doivent toujours renvoyer 2xx" | tee -a "$OUTPUT_DIR/waf-proof.log"
