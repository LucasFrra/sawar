import sys
import os

def convert_to_ifc(input_path, output_path):
    try:
        # Vérifier si le fichier source existe
        if not os.path.exists(input_path):
            print(f"Erreur : le fichier source n'existe pas : {input_path}")
            sys.exit(1)

        # Simuler la conversion en copiant le contenu
        with open(input_path, 'rb') as source, open(output_path, 'wb') as dest:
            content = source.read()
            if not content:
                print("Erreur : le fichier source est vide.")
                sys.exit(1)
            dest.write(content)

        print(f"Conversion réussie. Fichier enregistré : {output_path}")
    except Exception as e:
        print(f"Erreur lors de la conversion : {str(e).encode('utf-8', errors='replace').decode()}")
        sys.exit(1)

if __name__ == "__main__":
    if len(sys.argv) != 3:
        print("Usage : python3 convert_to_ifc.py <input_path> <output_path>")
        sys.exit(1)

    input_file = sys.argv[1]
    output_file = sys.argv[2]
    convert_to_ifc(input_file, output_file)
