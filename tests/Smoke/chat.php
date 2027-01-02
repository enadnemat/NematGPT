<?php
require 'vendor/autoload.php'; $_SERVER['OPENROUTER_API_KEY']='fake-key';
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Http;
use App\Models\Conversation;
use App\Http\Controllers\ChatGPTController;
use App\Services\ChatService;
use Illuminate\Http\Request;
config(['database.default'=>'sqlite','chat.default'=>'OpenRouter','chat.providers.OpenRouter.key'=>'fake-key','chat.providers.OpenRouter.model'=>'openrouter/free','database.connections.sqlite.database'=>':memory:', 'session.driver'=>'array']);
DB::purge('sqlite');
if(DB::connection()->getDatabaseName()!==':memory:')exit('unsafe');
Artisan::call('migrate',['--force'=>true]);
function check($ok,$msg){if(!$ok)throw new Exception($msg);echo "OK $msg\n";}
foreach([1,2] as $i) DB::table('users')->insert(['name'=>'Tester','email'=>"$i@test.test",'password'=>'disabled']);
auth()->loginUsingId(1);
$c=new ChatGPTController;
view()->share('errors',new Illuminate\Support\ViewErrorBag);
check(str_contains($c->index()->render(),'What can I help'),'empty dashboard');
Http::fake(['*'=>Http::sequence()->pushStatus(503)->push(['choices'=>[['message'=>['content'=>'answer']]]])->push(['choices'=>[['message'=>['content'=>'next']]]])->pushStatus(401)->push(["choices"=>[["message"=>["content"=>"local"]]],"usage"=>["total_tokens"=>33]])]);
function ask($p,$id=null){global $c;$c->ask(Request::create('/chatgpt/ask','POST',['prompt'=>$p,'chat_id'=>$id]),new ChatService);}
ask('first');
ask('second',1);
check(str_contains($c->index(1)->render(),'answer'),'conversation rendering');
$req=Http::recorded()->last()[0];
check($req->hasHeader('Authorization','Bearer fake-key') && $req->url()==='https://openrouter.ai/api/v1/chat/completions' && $req['model']==='openrouter/free' && count($req['messages'])===3,'retry, auth and context');
try{ask('third');throw new Exception('401 failed');}catch(Illuminate\Validation\ValidationException $e){check(count(Http::recorded()->last()[0]['messages'])===1 && Conversation::count()===1,'isolated new chat and 401');}
$c->update(Request::create('/','PATCH',['title'=>'Renamed','pinned'=>1,'archived'=>1]),1);
check(Conversation::first()->title==='Renamed' && Conversation::first()->archived && Conversation::first()->pinned,'rename archive pin');
auth()->loginUsingId(2);
foreach([fn()=>$c->index(1),fn()=>$c->destroy(1),fn()=>$c->export(1),fn()=>ask('test',1)] as $test){
try{$test();throw new Exception('unauthorized');}catch(Illuminate\Database\Eloquent\ModelNotFoundException $e){echo "OK ownership\n";}}
auth()->loginUsingId(1);
$c->destroy(1);
check(App\Models\Message::count()===0 && Conversation::count()===0,'deletion');


$admin=new App\Http\Controllers\AdminController;
try{$admin->index();throw new Exception("admin accessible");}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'admin denied');}
Artisan::call('nemat:admin',['id'=>1]);
auth()->loginUsingId(1);
$file=Illuminate\Http\UploadedFile::fake()->createWithContent('test.csv',"a,b\n1,2");
$c->ask(Request::create('/','POST',['provider'=>'Ollama','tool'=>'Summarize'],[],['attachment'=>$file]),new ChatService);
$req=Http::recorded()->last()[0];
check(!$req->hasHeader('Authorization') && str_contains($req->url(),'127.0.0.1:11434') && str_contains($req['messages'][1]['content'],'a,b'),'Ollama file and tool');
check(DB::table('chat_events')->count()===4 && DB::table('chat_events')->sum('tokens')==33 && str_contains($admin->index()->render(),'Model activity'),'analytics');
$admin->access(Request::create('/','PATCH',['chat_enabled'=>0]),2);
auth()->loginUsingId(2);
try{ask('blocked');throw new Exception("access failed");}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'chat paused');}
$vault=new App\Services\ProviderKeys;
$controller=new App\Http\Controllers\KeyController;
$dummy='dummy-personal-test-1234';
config(['chat.providers.Groq.key'=>null]);
$controller->change(Request::create('/','POST',['api_key'=>$dummy]),'Groq',$vault);
check($vault->get('Groq')===$dummy && !str_contains(DB::table('provider_keys')->value('secret'),$dummy),'encrypted personal key');
$html=$controller->index($vault)->getContent();
check(str_contains($html,'Personal key saved') && !str_contains($html,$dummy),'masked settings');
auth()->loginUsingId(1);
check(!$vault->get('Groq'),'account isolation');
auth()->loginUsingId(2);
$vault->save('Groq',$dummy.'b');
check($vault->get('Groq')===$dummy.'b','replacement');
$controller->change(Request::create('/','DELETE'),'Groq',$vault);
check(!$vault->get('Groq'),'removal');
auth()->loginUsingId(1);
$vault->save('Gemini',$dummy);
$html=$c->index()->render();
check(str_contains($html,'gpt-oss-20b') && !str_contains($html,$dummy) && !str_contains($html,'fake-key'),'catalog without credentials');
