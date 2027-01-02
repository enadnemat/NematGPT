using System;
using System.IO;
using System.Diagnostics;
using System.Windows.Forms;
using System.Drawing;
using System.Net;
using System.Threading;

class Launcher : Form {
    static string root = AppDomain.CurrentDomain.BaseDirectory;
    static string app = Path.Combine(root, "NematGPT");
    static string php = Path.Combine(root, "php", "php.exe");
    static bool portable = File.Exists(Path.Combine(root, "portable.txt"));
    static int port = portable ? 8712 : 8000;
    static string url = "http://127.0.0.1:" + port;
    static Process server;
    TextBox router = new TextBox(), openai = new TextBox();
    Button start = new Button();

    static Process Run(string args, string cwd, string key, string second) {
        var info = new ProcessStartInfo(php, args) { WorkingDirectory=cwd, UseShellExecute=false, CreateNoWindow=true };
        if (key.Length>0) info.EnvironmentVariables["OPENROUTER_API_KEY"]=key;
        if (second.Length>0) info.EnvironmentVariables["OPENAI_API_KEY"]=second;
        return Process.Start(info);
    }
    static bool Ready() {
        try {
            var req=(HttpWebRequest)WebRequest.Create(url+"/");
            req.Timeout=1500; req.Proxy=null; req.AllowAutoRedirect=false;
            using(var resp=req.GetResponse())
            using(var reader=new StreamReader(resp.GetResponseStream()))
                return reader.ReadToEnd().Contains("<title>NematGPT 2.0</title>");
        } catch {return false;}
    }
    static void Open() {
        var edge=Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ProgramFilesX86),@"Microsoft\Edge\Application\msedge.exe");
        if(File.Exists(edge)) Process.Start(edge,"--app="+url+"/dashboard");
        else Process.Start(url+"/dashboard");
    }
    static void Setup() {
        if(!portable) return;
        if(portable) {
            File.WriteAllText(Path.Combine(root,"php","php.ini"),
                "extension_dir=\""+Path.Combine(root,"php","ext")+"\"\r\ncurl.cainfo=\""+Path.Combine(root,"cacert.pem")+"\"\r\n"+
                "extension=curl\r\nextension=mbstring\r\nextension=openssl\r\nextension=fileinfo\r\nextension=pdo_sqlite\r\nextension=sqlite3\r\nextension=zip\r\ndisplay_errors=Off\r\nmemory_limit=256M\r\n");
            var env=Path.Combine(app,".env");
            if(!File.Exists(env)) {
                var bytes=new byte[32];
                using(var rng=System.Security.Cryptography.RandomNumberGenerator.Create()) rng.GetBytes(bytes);
                File.WriteAllText(env,"APP_NAME=\"NematGPT 2.0\"\nAPP_ENV=production\nAPP_DEBUG=false\nAPP_KEY=base64:"+Convert.ToBase64String(bytes)+"\nAPP_URL="+url+"\nDB_CONNECTION=sqlite\nSESSION_COOKIE=nemat_portable\nNEMAT_DESKTOP=true\n");
            }
            using(File.Open(Path.Combine(app,"database","database.sqlite"),FileMode.OpenOrCreate)) {}
        }
        using(var p=Run("artisan migrate --force",app,"","")) {
            p.WaitForExit();
            if(p.ExitCode!=0) throw new Exception("Database setup failed. Check storage/logs and the PHP runtime.");
        }
    }
    void LabelAt(string text,int y) {
        Controls.Add(new Label { Text=text, Left=24, Top=y, Width=400, Height=30 });
    }
    public Launcher() {
        Text="NematGPT 2.0"; Icon=Icon.ExtractAssociatedIcon(Application.ExecutablePath);
        Font=new Font("Segoe UI",10); StartPosition=FormStartPosition.CenterScreen;
        ClientSize=new Size(452,335); FormBorderStyle=FormBorderStyle.FixedDialog; MaximizeBox=false;
        BackColor=Color.White;
        LabelAt("NematGPT 2.0   /   Start a session",20);
        LabelAt("Leave both fields blank to use Ollama or server settings.",56);
        LabelAt("OpenRouter key (optional)",98); LabelAt("OpenAI key (optional)",172);
        router.SetBounds(24,126,400,30); openai.SetBounds(24,200,400,30);
        router.UseSystemPasswordChar=openai.UseSystemPasswordChar=true;
        start.Text="Open NematGPT"; start.SetBounds(24,263,400,44);
        start.FlatStyle=FlatStyle.Flat; start.BackColor=Color.FromArgb(86,81,217); start.ForeColor=Color.White;
        Controls.AddRange(new Control[]{router,openai,start}); AcceptButton=start;
        start.Click+=delegate {
            try {
                if(!Ready()) {
                    Setup();
                    server=Run("-S 127.0.0.1:"+port+" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php",
                        Path.Combine(app,"public"),router.Text.Trim(),openai.Text.Trim());
                    router.Clear();openai.Clear();
                    for(int i=0;i<30 && !server.HasExited && !Ready();i++) Thread.Sleep(250);
                    if(server.HasExited || !Ready()) throw new Exception("Cannot start the local server. Check port "+port+".");
                }
                Open(); WindowState=FormWindowState.Minimized;
                router.Enabled=openai.Enabled=false; Text="NematGPT 2.0 - Close to stop the server";
            } catch(Exception e){MessageBox.Show(e.Message,Text);}
        };
        FormClosed+=delegate{if(server!=null && !server.HasExited) server.Kill();};
    }
    [STAThread] static void Main(string[] args) {
        Application.EnableVisualStyles();
        if(args.Length==1 && args[0]=="--setup"){Setup();return;}
        if(Ready()){Open();return;}
        Application.Run(new Launcher());
    }
}
