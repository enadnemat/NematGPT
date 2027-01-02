NematGPT 2.0 | Windows x64

Extract the ZIP into a short, writable folder such as C:\Apps\NematGPT2.
Run NematGPT 2.0.exe. This local build is unsigned. Windows requires the Microsoft Visual C++ x64 runtime for PHP, .NET Framework 4.8 and Edge for app mode.

Enter optional OpenRouter or OpenAI keys in the launcher. Keys entered here are passed to PHP for this session. Leave them empty to use Ollama. Install Ollama separately, start it, and run ollama pull llama3.2 before using that model. Use a local model for offline operation.

You can also leave the launcher fields empty and use API keys in the dashboard after login. Save, replace, test or remove personal keys for OpenRouter, OpenAI, Gemini or Groq. Keys are encrypted using the local app key. Protect your .env file and database together. Model access and fees depend on your account.

Click Open NematGPT. Register a local account. The first account in a fresh portable installation is administrator. Keep your launcher minimized while chatting. Close the launcher to stop its server on 127.0.0.1:8712. Use only on a trusted, single-user computer. Do not expose this development server to a network.

Start a new chat to choose provider, model and tool. Existing conversations keep their selected provider after the first successful send. For imported conversations choose the provider carefully. Recent messages and uploaded text will be sent to that provider. Use + to attach one UTF-8 TXT, MD, CSV, JSON or LOG file, up to 20,000 characters and 256 KiB. Documents are stored as message text. Avoid confidential material. Reattach a file if a request fails.

Administration shows 30 days of counts, reported tokens and response times. It can pause chat for non-admin accounts. Deleting a conversation removes its messages. Aggregate reporting still counts its requests.

Personal data is stored in NematGPT\database\database.sqlite and NematGPT\storage. Keep NematGPT\.env private. Back up the extracted folder while stopped. Do not share it after use. The original ZIP contains no personal database or keys.
