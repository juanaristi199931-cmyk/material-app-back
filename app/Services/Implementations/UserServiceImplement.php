<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\UserServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\User;
    use App\Models\UserYard;
    use App\Support\UserAccess;
    use App\Validator\{UserValidator, ProfileValidator};
    use App\Traits\Commons;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Hash;
    use Illuminate\Support\Facades\DB;
    
    class UserServiceImplement implements UserServiceInterface {

        use Commons;

        private $user;
        private $validator;
        private $profileValidator;

        function __construct(UserValidator $validator, ProfileValidator $profileValidator){
            $this->user = new User;
            $this->validator = $validator;
            $this->profileValidator = $profileValidator;
        }    

        function list(int $displayAll){
            try {
                $sql = $this->user->from('users as u')
                ->select(
                    'u.id',
                    'u.document_number as documentNumber',
                    'u.name as name',
                    'u.phone as phone',
                )
                ->when($displayAll === 0, function ($q) {
                    return $q->where('u.active', 1);
                })
                ->get();

                if (count($sql) > 0){
                    $data = $sql->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'documentNumber' => $item->documentNumber,
                            'name' => $item->name,
                            'phone' => $item->phone,
                            'yards' => $item->yards->pluck('name')->toArray(),
                        ];
                    });
                    return response()->json([
                        'data' => $data
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay usuarios para mostrar',
                                'detail' => 'Aun no ha registrado ninguna zona'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los usuarios',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $user){
            try {
                $validation = $this->validate($this->validator, $user, null, 'registrar', 'usuario', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                if ($error = app(UserAccess::class)->saveError($user, null)) {
                    return response()->json([
                        'message' => [['text' => 'No se registró el usuario', 'detail' => $error]]
                    ], Response::HTTP_FORBIDDEN);
                }
                DB::transaction(function () use ($user) {
                    $sql = $this->user::create([
                        'document_number' => $user['documentNumber'],
                        'name' => $user['name'],
                        'phone' => $user['phone'],
                        'active' => $user['active'],
                        'password' => Hash::make($user['password']),
                        'change_yard' => $user['changeYard'],
                        'list_Yards' => $user['listYards']
                    ]);
                    $yards = $user['yards'];
                    if(!empty($yards)) {
                        $userId = $sql->id;
                        $userYards = [];
                        foreach ($yards as $itemYard) {
                            $userYards[] = [
                                'user' => $userId,
                                'yard' => $itemYard,
                            ];
                        }
                        UserYard::insert($userYards);
                    }                    
                    $sql->assignRole($user['roles']);
                });
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Usuario registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el usuario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $user, int $id){
            try {
                $validation = $this->validate($this->validator, $user, $id, 'actualizar', 'usuario', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->user::find($id);
                if(!empty($sql)) {
                    if ($error = app(UserAccess::class)->saveError($user, $sql)) {
                        return response()->json([
                            'message' => [['text' => 'No se actualizó el usuario', 'detail' => $error]]
                        ], Response::HTTP_FORBIDDEN);
                    }
                    DB::transaction(function () use ($sql, $user, $id) {
                        $sql->document_number = $user['documentNumber'];
                        $sql->name = $user['name'];
                        $sql->phone = $user['phone'];
                        $sql->active = $user['active'];
                        $sql->password = empty($user['password']) ? $sql->password : Hash::make($user['password']);
                        $sql->change_yard = $user['changeYard'];
                        $sql->list_yards = $user['listYards'];
                        $sql->save();
                        UserYard::where('user', $id)->delete();
                        $yards = $user['yards'];
                        if(!empty($yards)) {
                            $userYards = [];
                            foreach ($yards as $itemYard) {
                                $userYards[] = [
                                    'user' => $id,
                                    'yard' => $itemYard,
                                ];
                            }
                            UserYard::insert($userYards);
                        }  
                        $sql->roles()->detach();
                        $sql->assignRole($user['roles']);
                    });
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Usuario actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el usuario',
                                'detail' => 'El usuario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                $errorMessage = $e->getMessage();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el usuario',
                            'detail' => 'Si este problema persiste, contacte con un administrador '.$errorMessage
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->user::find($id);
                if(!empty($sql)) {
                    if ($error = app(UserAccess::class)->deleteError($sql)) {
                        return response()->json([
                            'message' => [['text' => 'No se eliminó el usuario', 'detail' => $error]]
                        ], Response::HTTP_FORBIDDEN);
                    }
                    $adminUser = $sql->roles->where('pivot.role_id', 1)->count();
                    if ($adminUser === 0) {
                        $sql->delete();
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Usuario eliminado con éxito',
                                    'detail' => null
                                ]
                            ]
                        ], Response::HTTP_OK);
                    } else {
                        return response()->json([
                            'message' => [
                                [
                                    'text' => 'Acción no permitida',
                                    'detail' => 'No puede eliminar usuarios relacionados al rol administrador'
                                ]
                            ]
                        ], Response::HTTP_INTERNAL_SERVER_ERROR);
                    }
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el usuario',
                                'detail' => 'El usuario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el usuario',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el usuario',
                                'detail' => 'El usuaio se encuentra asociado a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->user::select(
                    'id',
                    'document_number as documentNumber',
                    'name',
                    'phone',
                    'active',
                    'editable',
                    'change_yard as changeYard',
                    'list_yards as listYards',
                )
                ->where('id', $id)
                ->first();
                if(!empty($sql)) {
                    $roles = $sql->roles->pluck('id');
                    unset($sql->roles);
                    $sql->roles = $roles;
                    $sql->yards = $sql->yards()
                        ->pluck('yards.id')
                        ->toArray();
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El usuario no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el usuario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function updateProfile(array $user, int $id){
            try {
                if ($id !== Auth::id()) {
                    return response()->json([
                        'message' => [['text' => 'No se actualizó el perfil', 'detail' => 'Solo puede cambiar su propia contraseña']]
                    ], Response::HTTP_FORBIDDEN);
                }
                $validation = $this->validate($this->profileValidator, $user, $id, 'actualizar', 'perfil', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->user::find($id);
                if(!empty($sql)) {
                    $sql->password = Hash::make($user['password']);
                    $sql->save();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Perfil actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el perfil',
                                'detail' => 'El usuario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el perfil',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>