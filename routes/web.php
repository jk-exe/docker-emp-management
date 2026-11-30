<?php

/** @var \Laravel\Lumen\Routing\Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

$router->get('/', function () use ($router) {
    return $router->app->version();
});
$router->get('/test',function(){
    return "api is working";
});
$router->get("/testapi","pattern\StarController@printStars");
$router->post("auth/register","Auth\RegisterController@save");
$router->post("task/save","Task\TaskController@save");
$router->post("task/fetch","Task\TaskController@fetch");
$router->post("task/delete","Task\TaskController@delete");
//$router->post("send-message","RabbitMQConsumer@sendMessage");
//employee routes//
$router->group(['middleware' => 'jwt'], function () use ($router){
$router->post("employee/save","Emp\EmployeeController@save");
$router->post("employee/fetch","Emp\EmployeeController@fetch");
$router->post("employee/upload","Emp\EmployeeController@upload");
$router->post('employee/departments',"Emp\EmployeeController@fetchDepartments");
$router->post('employee/export',"Emp\EmployeeController@export");
$router->post('employee/showProgress',"Emp\EmployeeController@showProgress");
$router->post('employee/download',"Emp\EmployeeController@download");
});

//repository based api//
$router->post("employee/fetchAll","Emp\EmployeeController@fetchAllEmployee");
$router->post('ai/chat',"Emp\EmployeeController@callai");
$router->post('ai/vectar',"Emp\EmployeeController@makevector");
$router->post('ai/qdrant',"Emp\EmployeeController@searchQdrant");
$router->post('auth/login',"Auth\LoginController@login");
$router->post('auth/refresh',"Auth\LoginController@refresh");
$router->post('master/skills',"Master\MasterController@getSkills");
$router->post("master/designation","Master\MasterController@getDesignation");
$router->post("master/education","Master\MasterController@getEducation");
$router->get('employee/profile-image/{filename}','Emp\EmployeeController@profileImage');
$router->post('project/uploadsrs','Project\ProjectController@uploadSrsDocument');
$router->post('project/extractText','Project\ProjectController@extractTextFromFile');
$router->post('project/getModelResponse','Project\ProjectController@polishContentByGemini');
