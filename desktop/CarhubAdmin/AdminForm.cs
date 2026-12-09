using System;
using System.Collections;
using System.Collections.Generic;
using System.Drawing;
using System.Net.Http;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace CarhubAdmin
{
    internal sealed class AdminForm : Form
    {
        private readonly TextBox server = new TextBox { Text = "http://127.0.0.1:8001", Width = 180 };
        private readonly TextBox email = new TextBox { Width = 170 };
        private readonly TextBox password = new TextBox { Width = 130, UseSystemPasswordChar = true };
        private readonly ComboBox type = new ComboBox { DropDownStyle = ComboBoxStyle.DropDownList, Width = 145 };
        private readonly TextBox search = new TextBox { Width = 220 };
        private readonly Label status = new Label { Dock = DockStyle.Fill, AutoEllipsis = true, Padding = new Padding(6) };
        private readonly ListBox records = new ListBox { Dock = DockStyle.Fill, IntegralHeight = false };
        private readonly TableLayoutPanel fields = new TableLayoutPanel { Dock = DockStyle.Fill, AutoScroll = true, ColumnCount = 2 };
        private readonly TableLayoutPanel workspace = new TableLayoutPanel { Dock = DockStyle.Fill, RowCount = 3 };
        private readonly Dictionary<string, TextBox> inputs = new Dictionary<string, TextBox>();
        private readonly string[] endpoints = { "brands", "models", "cars", "categories", "parts", "compatibilities" };
        private readonly Button signIn;
        private readonly Button signOut;
        private ApiClient api;
        private int page = 1;
        private int lastPage = 1;
        private bool busy;

        public AdminForm()
        {
            Text = "CARHUB – Katalógusadminisztráció";
            ClientSize = new Size(1080, 670);
            MinimumSize = new Size(820, 460);
            Font = new Font("Segoe UI", 10);
            signIn = Button("Belépés", LoginAsync);
            signOut = Button("Kilépés", LogoutAsync);
            signOut.Enabled = false;
            var shell = new TableLayoutPanel { Dock = DockStyle.Fill, RowCount = 3, Padding = new Padding(10) };
            shell.RowStyles.Add(new RowStyle(SizeType.AutoSize));
            shell.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
            shell.RowStyles.Add(new RowStyle(SizeType.Absolute, 36));
            shell.Controls.Add(Row(Label("Cím"), server, Label("E-mail"), email, Label("Jelszó"), password, signIn, signOut));
            shell.Controls.Add(workspace);
            shell.Controls.Add(status);
            Controls.Add(shell);
            AcceptButton = signIn;

            type.Items.AddRange(new[] { "Márkák", "Modellek", "Autóváltozatok", "Kategóriák", "Alkatrészek", "Kompatibilitások" });
            type.SelectedIndex = 0;
            type.SelectedIndexChanged += async (sender, args) => await RunAsync(() => LoadAsync(1));
            records.SelectedIndexChanged += (sender, args) => FillSelected();
            fields.ColumnStyles.Add(new ColumnStyle(SizeType.Absolute, 220));
            fields.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
            var split = new SplitContainer { Size = new Size(950, 500), Dock = DockStyle.Fill, SplitterDistance = 400 };
            split.Panel1.Controls.Add(records);
            split.Panel2.Controls.Add(fields);
            workspace.RowStyles.Add(new RowStyle(SizeType.AutoSize));
            workspace.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
            workspace.RowStyles.Add(new RowStyle(SizeType.AutoSize));
            workspace.Controls.Add(Row(type, Label("Keresés"), search, Button("Keresés", () => LoadAsync(1)),
                Button("Előző", () => LoadAsync(Math.Max(1, page - 1))), Button("Következő", () => LoadAsync(Math.Min(lastPage, page + 1)))));
            workspace.Controls.Add(split);
            workspace.Controls.Add(Row(Button("Új rekord", () => { records.ClearSelected(); FillSelected(); return Task.FromResult(0); }),
                Button("Mentés", SaveAsync), Button("Törlés", DeleteAsync)));
            workspace.Enabled = false;
            FormClosed += (sender, args) => { if (api != null) api.Dispose(); };
        }

        private string Endpoint { get { return endpoints[type.SelectedIndex]; } }
        private Record Selected { get { return records.SelectedItem as Record; } }

        private async Task LoginAsync()
        {
            if (api != null) return;
            var client = new ApiClient(server.Text);
            try { await client.LoginAsync(email.Text, password.Text); }
            catch { client.Dispose(); throw; }
            finally { password.Clear(); }
            api = client;
            signOut.Enabled = true;
            signIn.Enabled = false;
            server.Enabled = false;
            AcceptButton = null;
            workspace.Enabled = true;
            await LoadAsync(1);
        }

        private async Task LogoutAsync()
        {
            if (api == null) return;
            try { await api.LogoutAsync(); }
            finally
            {
                api.Dispose();
                api = null;
                signOut.Enabled = false;
                signIn.Enabled = true;
                server.Enabled = true;
                AcceptButton = signIn;
                workspace.Enabled = false;
                records.Items.Clear();
                ClearFields();
                status.Text = "Kijelentkeztél.";
            }
        }

        private async Task LoadAsync(int requestedPage)
        {
            if (api == null) return;
            var response = await api.SendAsync(HttpMethod.Get,
                Endpoint + "?page=" + requestedPage + "&q=" + Uri.EscapeDataString(search.Text.Trim()));
            var result = (Dictionary<string, object>)response["records"];
            page = Convert.ToInt32(result["current_page"]);
            lastPage = Convert.ToInt32(result["last_page"]);
            ClearFields();
            records.Items.Clear();
            foreach (var item in (Dictionary<string, object>)response["fields"])
            {
                var input = new TextBox { Dock = DockStyle.Top, AccessibleName = Convert.ToString(item.Value) };
                int row = inputs.Count;
                fields.RowStyles.Add(new RowStyle(SizeType.AutoSize));
                fields.Controls.Add(Label(input.AccessibleName), 0, row);
                fields.Controls.Add(input, 1, row);
                inputs.Add(item.Key, input);
            }
            foreach (Dictionary<string, object> row in (IList)result["data"]) records.Items.Add(new Record(row));
            FillSelected();
            status.Text = string.Format("{0} találat · {1}/{2}. oldal", result["total"], page, lastPage);
        }

        private void ClearFields()
        {
            while (fields.Controls.Count > 0) fields.Controls[0].Dispose();
            fields.RowStyles.Clear();
            inputs.Clear();
        }

        private void FillSelected()
        {
            var selected = Selected;
            foreach (var input in inputs)
            {
                object value;
                if (selected == null || !selected.Data.TryGetValue(input.Key, out value))
                {
                    input.Value.Text = input.Key == "is_demo" || input.Key == "style_points" ? "0"
                        : input.Key == "level" ? "street" : "";
                }
                else input.Value.Text = value is bool ? ((bool)value ? "1" : "0") : Convert.ToString(value);
            }
        }

        private async Task SaveAsync()
        {
            var data = new Dictionary<string, object>();
            foreach (var input in inputs)
            {
                var value = input.Value.Text.Trim();
                data[input.Key] = value.Length == 0 ? null : value;
            }
            var selected = Selected;
            await api.SendAsync(selected == null ? HttpMethod.Post : HttpMethod.Put,
                selected == null ? Endpoint : Endpoint + "/" + selected.Id, data);
            await LoadAsync(page);
            status.Text = "Az adatot mentettük.";
        }

        private async Task DeleteAsync()
        {
            var selected = Selected;
            if (selected == null || MessageBox.Show(this, "Törlöd ezt a rekordot?\n" + selected, "Törlés",
                MessageBoxButtons.YesNo, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2) != DialogResult.Yes) return;
            await api.SendAsync(HttpMethod.Delete, Endpoint + "/" + selected.Id);
            await LoadAsync(page);
            status.Text = "A rekordot töröltük.";
        }

        private async Task RunAsync(Func<Task> action)
        {
            if (busy) return;
            busy = true;
            UseWaitCursor = true;
            Enabled = false;
            try { await action(); }
            catch (Exception exception) { status.Text = exception.Message; }
            finally { Enabled = true; UseWaitCursor = false; busy = false; }
        }

        private Button Button(string text, Func<Task> action)
        {
            var button = new Button { Text = text, AutoSize = true };
            button.Click += async (sender, args) => await RunAsync(action);
            return button;
        }

        private static Label Label(string value)
        {
            return new Label { Text = value, AutoSize = true, Padding = new Padding(0, 6, 0, 0) };
        }

        private static FlowLayoutPanel Row(params Control[] controls)
        {
            var row = new FlowLayoutPanel { AutoSize = true, Dock = DockStyle.Fill };
            row.Controls.AddRange(controls);
            return row;
        }

        private sealed class Record
        {
            public readonly Dictionary<string, object> Data;
            public Record(Dictionary<string, object> data) { Data = data; }
            public string Id { get { return Convert.ToString(Data["id"]); } }
            public override string ToString()
            {
                foreach (var field in new[] { "name", "trim_name", "fitment_notes" })
                {
                    object value;
                    if (Data.TryGetValue(field, out value) && !string.IsNullOrEmpty(Convert.ToString(value))) return "#" + Id + "  " + value;
                }
                return "#" + Id;
            }
        }
    }
}
