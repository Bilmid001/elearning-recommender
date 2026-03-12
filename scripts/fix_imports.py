import sys
import os

# Add recommender directory to Python path
sys.path.insert(0, os.path.join(os.path.dirname(__file__), '..', 'recommender'))

# Now imports should work
try:
    from content_based import ContentBasedRecommender
    from collaborative import CollaborativeRecommender
    print("✓ Imports successful!")
except ImportError as e:
    print(f"✗ Import error: {e}")
    print("\nTroubleshooting:")
    print("1. Make sure you're in the project root directory")
    print("2. Check that content_based.py exists in recommender/")
    print("3. Verify Python can access the files")
