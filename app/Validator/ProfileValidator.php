<?php
    namespace App\Validator;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Validator;
    use Illuminate\Validation\Rule;

    class ProfileValidator {

        private $data;

        public function validate($data){
            $this->data = $data;
            return Validator::make($this->data, $this->rules(), $this->messages());            
        }

        private function rules(){
            return[                             
                "password" => ["required", "min:5", "max:20", Rule::notIn([Auth::user()->document_number])],
                "confirmPassword" => "required|same:password"
            ];
        }

        private function messages(){
            return [ 
                "password.not_in" => "La contraseña no puede ser igual al número de documento",
                "password.min" => "La contraseña debe tener un mínimo de 5 caracteres",
                "password.max" => "La contraseña debe tener un máximo de 20 caracteres",
                "password.required" => "La clave es requerida", 
                "confirmPassword.same" => "La contraseña no coincide con la confirmación",
                "confirmPassword.required" => "La confirmación de la clave es requerida"
            ];
        }
    }
?>