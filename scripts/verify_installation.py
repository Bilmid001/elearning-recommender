import sys
import importlib

def check_module(module_name):
    """Check if a Python module is installed"""
    try:
        importlib.import_module(module_name)
        return True
    except ImportError:
        return False

def main():
    print("="*60)
    print("VERIFYING PYTHON ENVIRONMENT")
    print("="*60)
    
    # Check Python version
    version = sys.version_info
    print(f"\nPython Version: {version.major}.{version.minor}.{version.micro}")
    
    if version.major >= 3 and version.minor >= 8:
        print("✓ Python version is compatible (3.8+)")
    else:
        print("✗ Python 3.8+ required")
        return
    
    # Check required modules
    print("\nChecking required libraries:")
    
    modules = {
        'pandas': 'pandas',
        'numpy': 'numpy',
        'sklearn': 'scikit-learn',
        'scipy': 'scipy',
        'matplotlib': 'matplotlib',
        'seaborn': 'seaborn',
        'joblib': 'joblib',
        'mysql.connector': 'mysql-connector-python'
    }
    
    all_installed = True
    for module, package in modules.items():
        if check_module(module):
            print(f"✓ {package} installed")
        else:
            print(f"✗ {package} NOT installed")
            all_installed = False
    
    if all_installed:
        print("\n✅ All dependencies satisfied!")
        print("\nYou can now run:")
        print("  python scripts/generate_sample_data.py")
        print("  python scripts/train_models.py")
    else:
        print("\n❌ Some dependencies missing!")
        print("\nInstall missing packages:")
        print("  pip install pandas numpy scikit-learn scipy matplotlib seaborn joblib mysql-connector-python")

if __name__ == "__main__":
    main()
