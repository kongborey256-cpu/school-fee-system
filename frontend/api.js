const API = "http://localhost:8000";

function getCookie(name) {
  const m = document.cookie.match(new RegExp("(^| )" + name + "=([^;]+)"));
  return m ? decodeURIComponent(m[2]) : null;
}

async function api(path, options = {}) {
  const method = options.method || "GET";
  const headers = {
    "Accept": "application/json",
    "Content-Type": "application/json",
    ...(options.headers || {}),
  };
  if (method !== "GET") headers["X-XSRF-TOKEN"] = getCookie("XSRF-TOKEN");
  return fetch(API + path, { ...options, method, headers, credentials: "include" });
}

async function csrf() {
  await fetch(API + "/sanctum/csrf-cookie", { credentials: "include" });
}