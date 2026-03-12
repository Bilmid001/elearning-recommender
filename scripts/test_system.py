import sys
import os
sys.path.insert(0, 'recommender')

import mysql.connector
import pandas as pd
import time
from content_based import ContentBasedRecommender
from collaborative import CollaborativeRecommender
from hybrid import HybridRecommender

def connect_db():
    """Connect to database"""
    return mysql.connector.connect(
        host='localhost',
        user='root',
        password='',
        database='elearning_db'
    )

def load_test_data(conn):
    """Load test data from database"""
    courses_df = pd.read_sql(
        "SELECT c.*, cat.category_name FROM courses c LEFT JOIN categories cat ON c.category_id = cat.category_id",
        conn
    )
    
    interactions_df = pd.read_sql(
        "SELECT i.*, e.enrollment_id as enrolled FROM interactions i LEFT JOIN enrollments e ON i.user_id = e.user_id AND i.course_id = e.course_id",
        conn
    )
    
    return courses_df, interactions_df

def test_content_based(courses_df, interactions_df, user_id=1):
    """Test content-based recommender"""
    print("\n" + "="*60)
    print("TESTING CONTENT-BASED RECOMMENDER")
    print("="*60)
    
    model = ContentBasedRecommender()
    model.load_model('models/content_based_model.pkl')
    
    user_interactions = interactions_df[interactions_df['user_id'] == user_id]
    
    start_time = time.time()
    recommendations = model.get_user_recommendations(user_interactions, courses_df, top_n=10)
    elapsed_time = time.time() - start_time
    
    print(f"\nGenerated {len(recommendations)} recommendations in {elapsed_time:.3f}s")
    print("\nTop 5 Recommendations:")
    for i, rec in enumerate(recommendations[:5], 1):
        course = courses_df[courses_df['course_id'] == rec['course_id']].iloc[0]
        print(f"{i}. {course['title']} (Score: {rec['score']:.2f})")
    
    return recommendations, elapsed_time

def test_collaborative(interactions_df, user_id=1):
    """Test collaborative filtering"""
    print("\n" + "="*60)
    print("TESTING COLLABORATIVE FILTERING")
    print("="*60)
    
    model = CollaborativeRecommender()
    model.load_model('models/collaborative_model.pkl')
    
    start_time = time.time()
    recommendations = model.get_user_recommendations(user_id, top_n=10)
    elapsed_time = time.time() - start_time
    
    print(f"\nGenerated {len(recommendations)} recommendations in {elapsed_time:.3f}s")
    print("\nTop 5 Recommendations:")
    for i, rec in enumerate(recommendations[:5], 1):
        print(f"{i}. Course ID: {rec['course_id']} (Score: {rec['score']:.2f})")
    
    return recommendations, elapsed_time

def test_hybrid(courses_df, interactions_df, user_id=1):
    """Test hybrid recommender"""
    print("\n" + "="*60)
    print("TESTING HYBRID RECOMMENDER")
    print("="*60)
    
    content_model = ContentBasedRecommender()
    content_model.load_model('models/content_based_model.pkl')
    
    collab_model = CollaborativeRecommender()
    collab_model.load_model('models/collaborative_model.pkl')
    
    hybrid_model = HybridRecommender()
    hybrid_model.content_model = content_model
    hybrid_model.collab_model = collab_model
    
    user_interactions = interactions_df[interactions_df['user_id'] == user_id]
    
    start_time = time.time()
    recommendations = hybrid_model.get_recommendations(user_id, user_interactions, courses_df, top_n=10)
    elapsed_time = time.time() - start_time
    
    print(f"\nGenerated {len(recommendations)} recommendations in {elapsed_time:.3f}s")
    print("\nTop 5 Recommendations:")
    for i, rec in enumerate(recommendations[:5], 1):
        course = courses_df[courses_df['course_id'] == rec['course_id']].iloc[0]
        print(f"{i}. {course['title']} (Score: {rec['score']:.2f})")
    
    return recommendations, elapsed_time

def main():
    """Run all tests"""
    print("="*60)
    print("E-LEARNING RECOMMENDER SYSTEM - TESTING")
    print("="*60)
    
    try:
        # Connect to database
        print("\nConnecting to database...")
        conn = connect_db()
        print("✓ Connected")
        
        # Load data
        print("\nLoading data...")
        courses_df, interactions_df = load_test_data(conn)
        print(f"✓ Loaded {len(courses_df)} courses and {len(interactions_df)} interactions")
        
        # Test user
        test_user_id = 1
        print(f"\nTesting with User ID: {test_user_id}")
        
        # Test content-based
        content_recs, content_time = test_content_based(courses_df, interactions_df, test_user_id)
        
        # Test collaborative
        collab_recs, collab_time = test_collaborative(interactions_df, test_user_id)
        
        # Test hybrid
        hybrid_recs, hybrid_time = test_hybrid(courses_df, interactions_df, test_user_id)
        
        # Summary
        print("\n" + "="*60)
        print("TEST SUMMARY")
        print("="*60)
        print(f"\nContent-Based:")
        print(f"  Recommendations: {len(content_recs)}")
        print(f"  Processing Time: {content_time:.3f}s")
        
        print(f"\nCollaborative:")
        print(f"  Recommendations: {len(collab_recs)}")
        print(f"  Processing Time: {collab_time:.3f}s")
        
        print(f"\nHybrid:")
        print(f"  Recommendations: {len(hybrid_recs)}")
        print(f"  Processing Time: {hybrid_time:.3f}s")
        
        print("\n✅ All tests completed successfully!")
        
        conn.close()
        
    except Exception as e:
        print(f"\n❌ Test failed: {e}")
        import traceback
        traceback.print_exc()

if __name__ == "__main__":
    main()
