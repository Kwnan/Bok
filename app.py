import os
import uuid
from flask import Flask, request, jsonify

app = Flask(__name__)
ADMIN_PASSWORD = os.environ.get("ADMIN_PASSWORD", "admin-change-me")

USERS = {}
TOKENS = {}

def make_token(account):
    t = uuid.uuid4().hex
    TOKENS[t] = account
    return t

def get_user_from_auth():
    auth = request.headers.get("Authorization", "")
    if not auth.startswith("Bearer "):
        return None, None
    token = auth[7:].strip()
    account = TOKENS.get(token)
    if not account or account not in USERS:
        return None, None
    return account, USERS[account]

def admin_auth():
    return request.headers.get("X-Admin-Password", "") == ADMIN_PASSWORD

# ---------- Mobile user endpoints ----------

@app.route("/api/mobile/register", methods=["POST"])
def register():
    data = request.get_json(silent=True) or {}
    acc = str(data.get("accountNumber", "")).strip()
    pwd = str(data.get("password", ""))
    name = str(data.get("fullName", "")).strip()
    if not acc or not pwd or not name:
        return jsonify({"error": "missing_fields"}), 400
    if acc in USERS:
        return jsonify({"error": "account_exists"}), 409
    USERS[acc] = {"password": pwd, "fullName": name, "balance": 2000.0, "active": True}
    token = make_token(acc)
    return jsonify({
        "accountNumber": acc,
        "fullAccountNumber": acc,
        "fullName": name,
        "token": token,
        "balance": 2000.0,
    }), 201

@app.route("/api/mobile/login", methods=["POST"])
def login():
    data = request.get_json(silent=True) or {}
    acc = str(data.get("accountNumber", "")).strip()
    pwd = str(data.get("password", ""))
    user = USERS.get(acc)
    if not user or user["password"] != pwd:
        return jsonify({"error": "invalid_credentials"}), 401
    if not user.get("active", True):
        return jsonify({"error": "account_banned"}), 403
    token = make_token(acc)
    return jsonify({
        "accountNumber": acc,
        "fullAccountNumber": acc,
        "fullName": user["fullName"],
        "token": token,
        "balance": user["balance"],
    }), 200

@app.route("/api/mobile/debit", methods=["POST"])
def debit():
    acc, user = get_user_from_auth()
    if not acc:
        return jsonify({"error": "unauthorized"}), 401
    data = request.get_json(silent=True) or {}
    try:
        amount = float(data.get("amount", 0))
    except (TypeError, ValueError):
        return jsonify({"error": "invalid_amount"}), 400
    if amount <= 0:
        return jsonify({"error": "invalid_amount"}), 400
    if amount > user["balance"]:
        return jsonify({"error": "insufficient_balance"}), 400
    user["balance"] -= amount
    return jsonify({"balance": user["balance"]}), 200

@app.route("/api/mobile/account", methods=["GET"])
def account():
    acc, user = get_user_from_auth()
    if not acc:
        return jsonify({"error": "unauthorized"}), 401
    return jsonify({
        "accountNumber": acc,
        "fullAccountNumber": acc,
        "fullName": user["fullName"],
        "balance": user["balance"],
    }), 200

@app.route("/api/mobile/welcome", methods=["GET"])
def welcome():
    return jsonify({"message": "مرحبا بك في بنكك", "version": "1.0"}), 200

@app.route("/api/mobile/customer-welcome", methods=["GET"])
def customer_welcome():
    acc, user = get_user_from_auth()
    if not acc:
        return jsonify({"error": "unauthorized"}), 401
    return jsonify({"message": "أهلاً " + user["fullName"], "balance": user["balance"]}), 200

# ---------- Admin endpoints ----------

@app.route("/api/admin/login", methods=["POST"])
def admin_login():
    data = request.get_json(silent=True) or {}
    if data.get("password") != ADMIN_PASSWORD:
        return jsonify({"error": "invalid_admin_password"}), 401
    return jsonify({"ok": True}), 200

@app.route("/api/admin/users", methods=["GET"])
def admin_users():
    if not admin_auth():
        return jsonify({"error": "unauthorized"}), 401
    out = []
    for acc, u in USERS.items():
        out.append({
            "accountNumber": acc,
            "fullName": u["fullName"],
            "balance": u["balance"],
            "active": u.get("active", True),
        })
    return jsonify({"users": out}), 200

@app.route("/api/admin/deposit", methods=["POST"])
def admin_deposit():
    if not admin_auth():
        return jsonify({"error": "unauthorized"}), 401
    data = request.get_json(silent=True) or {}
    acc = str(data.get("accountNumber", "")).strip()
    try:
        amount = float(data.get("amount", 0))
    except (TypeError, ValueError):
        return jsonify({"error": "invalid_amount"}), 400
    if acc not in USERS:
        return jsonify({"error": "not_found"}), 404
    USERS[acc]["balance"] += amount
    return jsonify({"balance": USERS[acc]["balance"]}), 200

@app.route("/api/admin/withdraw", methods=["POST"])
def admin_withdraw():
    if not admin_auth():
        return jsonify({"error": "unauthorized"}), 401
    data = request.get_json(silent=True) or {}
    acc = str(data.get("accountNumber", "")).strip()
    try:
        amount = float(data.get("amount", 0))
    except (TypeError, ValueError):
        return jsonify({"error": "invalid_amount"}), 400
    if acc not in USERS:
        return jsonify({"error": "not_found"}), 404
    if USERS[acc]["balance"] < amount:
        return jsonify({"error": "insufficient_balance"}), 400
    USERS[acc]["balance"] -= amount
    return jsonify({"balance": USERS[acc]["balance"]}), 200

@app.route("/api/admin/ban", methods=["POST"])
def admin_ban():
    if not admin_auth():
        return jsonify({"error": "unauthorized"}), 401
    data = request.get_json(silent=True) or {}
    acc = str(data.get("accountNumber", "")).strip()
    if acc not in USERS:
        return jsonify({"error": "not_found"}), 404
    USERS[acc]["active"] = not USERS[acc].get("active", True)
    return jsonify({"active": USERS[acc]["active"]}), 200

@app.route("/api/admin/delete", methods=["POST"])
def admin_delete():
    if not admin_auth():
        return jsonify({"error": "unauthorized"}), 401
    data = request.get_json(silent=True) or {}
    acc = str(data.get("accountNumber", "")).strip()
    if acc in USERS:
        del USERS[acc]
        return jsonify({"ok": True}), 200
    return jsonify({"error": "not_found"}), 404

@app.route("/", methods=["GET"])
def root():
    return jsonify({"status": "ok", "service": "bankak-mock"}), 200

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=int(os.environ.get("PORT", 5000)))
