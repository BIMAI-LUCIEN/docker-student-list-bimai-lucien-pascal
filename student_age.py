#!/usr/bin/env python3
"""
API REST student_list — CCNTechnologies POC Docker
Expose la liste des étudiants et leurs âges depuis /data/student_age.json
avec authentification HTTP Basic (toto:python).
"""

import json
import os
from flask import Flask, jsonify, abort, make_response
from flask_httpauth import HTTPBasicAuth

app = Flask(__name__)
auth = HTTPBasicAuth()

DATA_FILE = os.environ.get("STUDENT_AGE_FILE", "/data/student_age.json")
API_USERNAME = os.environ.get("API_USERNAME", "toto")
API_PASSWORD = os.environ.get("API_PASSWORD", "python")


def load_student_ages():
    """Charge le fichier JSON contenant les étudiants et leurs âges."""
    if not os.path.exists(DATA_FILE):
        return {}
    with open(DATA_FILE, "r", encoding="utf-8") as f:
        data = json.load(f)
    return data.get("student_ages", data)


@auth.get_password
def get_password(username):
    if username == API_USERNAME:
        return API_PASSWORD
    return None


@auth.error_handler
def unauthorized():
    return make_response(jsonify({"error": "Unauthorized access"}), 401)


@app.route("/ccntechnologies/api/v1.0/get_student_ages", methods=["GET"])
@auth.login_required
def get_student_ages():
    student_ages = load_student_ages()
    return jsonify({"student_ages": student_ages})


@app.route("/ccntechnologies/api/v1.0/get_student_ages/<student_name>", methods=["GET"])
@auth.login_required
def get_student_age(student_name):
    student_ages = load_student_ages()
    if student_name not in student_ages:
        abort(404)
    return jsonify({student_name: student_ages[student_name]})


@app.errorhandler(404)
def not_found(_error):
    return make_response(jsonify({"error": "Student not found"}), 404)


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=False)
