import ifcopenshell
import sys

def convert_to_ifc(input_file, output_file):
    try:
        # Charger le fichier 3D (exemple avec OBJ)
        model = ifcopenshell.open(input_file)
        
        # Sauvegarder en IFC
        model.write(output_file)
        print("Conversion réussie !")
    except Exception as e:
        print(f"Erreur lors de la conversion : {e}")

if __name__ == "__main__":
    input_path = sys.argv[1]
    output_path = sys.argv[2]
    convert_to_ifc(input_path, output_path)
