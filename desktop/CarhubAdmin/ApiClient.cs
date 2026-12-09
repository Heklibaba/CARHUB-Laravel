using System;
using System.Collections.Generic;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Text;
using System.Threading.Tasks;
using System.Web.Script.Serialization;

namespace CarhubAdmin
{
    internal sealed class ApiClient : IDisposable
    {
        private readonly HttpClient http = new HttpClient(new HttpClientHandler { AllowAutoRedirect = false });
        private readonly JavaScriptSerializer json = new JavaScriptSerializer();
        private string token;

        public ApiClient(string server)
        {
            Uri address;
            if (!Uri.TryCreate(server.Trim().TrimEnd('/') + "/", UriKind.Absolute, out address)
                || !string.IsNullOrEmpty(address.UserInfo)
                || !string.IsNullOrEmpty(address.Query)
                || !string.IsNullOrEmpty(address.Fragment)
                || !(address.Scheme == "https" || address.Scheme == "http" && address.IsLoopback))
            {
                throw new ArgumentException("Adj meg HTTPS-címet vagy helyi HTTP-címet, például http://127.0.0.1:8001.");
            }

            http.BaseAddress = address;
            http.Timeout = TimeSpan.FromSeconds(15);
            http.DefaultRequestHeaders.Accept.Add(new MediaTypeWithQualityHeaderValue("application/json"));
        }

        public async Task LoginAsync(string email, string password)
        {
            var data = new Dictionary<string, object> { { "email", email }, { "password", password } };
            token = (string)(await SendAsync(HttpMethod.Post, "session", data))["token"];
        }

        public async Task LogoutAsync()
        {
            try { await SendAsync(HttpMethod.Delete, "session"); }
            finally { token = null; }
        }

        public async Task<Dictionary<string, object>> SendAsync(HttpMethod method, string endpoint, object data = null)
        {
            using (var request = new HttpRequestMessage(method, "api/admin/" + endpoint))
            {
                if (token != null) request.Headers.Authorization = new AuthenticationHeaderValue("Bearer", token);
                if (data != null) request.Content = new StringContent(json.Serialize(data), Encoding.UTF8, "application/json");
                using (var response = await http.SendAsync(request))
                {
                    if ((int)response.StatusCode == 204) return new Dictionary<string, object>();
                    var body = await response.Content.ReadAsStringAsync();
                    if (response.Content.Headers.ContentType == null
                        || response.Content.Headers.ContentType.MediaType != "application/json")
                    {
                        throw new InvalidOperationException("A kiszolgáló nem JSON-választ adott. Ellenőrizd az alkalmazás címét.");
                    }

                    var result = json.Deserialize<Dictionary<string, object>>(body);
                    if (response.IsSuccessStatusCode) return result;

                    object errors;
                    if (result.TryGetValue("errors", out errors))
                    {
                        foreach (var error in (Dictionary<string, object>)errors)
                        {
                            var messages = (System.Collections.IList)error.Value;
                            if (messages.Count > 0) throw new InvalidOperationException(error.Key + ": " + messages[0]);
                        }
                    }
                    object message;
                    throw new InvalidOperationException(result.TryGetValue("message", out message)
                        ? Convert.ToString(message)
                        : "Sikertelen API-kérés: " + (int)response.StatusCode);
                }
            }
        }

        public void Dispose()
        {
            http.Dispose();
        }
    }
}
