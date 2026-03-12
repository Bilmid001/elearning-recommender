# ========================================
# FILE 3: recommender/content_based.py
# ========================================
CONTENT_BASED_PY = '''
"""
Content-Based Filtering Algorithm
Uses TF-IDF and Cosine Similarity
"""

import pandas as pd
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import joblib
import re

class ContentBasedRecommender:
    def __init__(self):
        self.tfidf = TfidfVectorizer(
            max_features=500,
            stop_words='english',
            ngram_range=(1, 2)
        )
        self.tfidf_matrix = None
        self.course_ids = None
        self.similarity_matrix = None
        
    def preprocess_text(self, text):
        """Clean and preprocess text"""
        if pd.isna(text):
            return ""
        text = str(text).lower()
        text = re.sub(r'[^a-zA-Z0-9\\s]', '', text)
        return text
    
    def create_content_vector(self, course_df):
        """
        Create content vectors for all courses
        Combines title, description, and tags
        """
        print("Creating content vectors...")
        
        # Combine text features
        course_df['content'] = (
            course_df['title'].fillna('') + ' ' +
            course_df['description'].fillna('') + ' ' +
            course_df['tags'].fillna('') + ' ' +
            course_df['category_name'].fillna('')
        )
        
        # Preprocess
        course_df['content'] = course_df['content'].apply(self.preprocess_text)
        
        # Create TF-IDF matrix
        self.tfidf_matrix = self.tfidf.fit_transform(course_df['content'])
        self.course_ids = course_df['course_id'].values
        
        print(f"✓ TF-IDF matrix created: {self.tfidf_matrix.shape}")
        return self.tfidf_matrix
    
    def compute_similarity(self):
        """Compute cosine similarity between all courses"""
        print("Computing course similarities...")
        self.similarity_matrix = cosine_similarity(self.tfidf_matrix)
        print(f"✓ Similarity matrix computed: {self.similarity_matrix.shape}")
        return self.similarity_matrix
    
    def get_recommendations(self, course_id, top_n=10):
        """
        Get top N similar courses for a given course
        """
        # Find index of course_id
        idx = np.where(self.course_ids == course_id)[0]
        
        if len(idx) == 0:
            return []
        
        idx = idx[0]
        
        # Get similarity scores
        sim_scores = list(enumerate(self.similarity_matrix[idx]))
        
        # Sort by similarity (descending)
        sim_scores = sorted(sim_scores, key=lambda x: x[1], reverse=True)
        
        # Get top N (excluding itself)
        sim_scores = sim_scores[1:top_n+1]
        
        # Get course indices and scores
        course_indices = [i[0] for i in sim_scores]
        scores = [i[1] for i in sim_scores]
        
        # Return course IDs and scores
        recommendations = [
            {'course_id': int(self.course_ids[i]), 'score': float(scores[idx])}
            for idx, i in enumerate(course_indices)
        ]
        
        return recommendations
    
    def get_user_recommendations(self, user_interactions, course_df, top_n=20):
        """
        Get recommendations based on user's interaction history
        """
        if len(user_interactions) == 0:
            # For new users, recommend popular courses
            return self.get_popular_courses(course_df, top_n)
        
        # Get courses user interacted with
        interacted_courses = user_interactions['course_id'].unique()
        
        # Collect recommendations from all interacted courses
        all_recommendations = {}
        
        for course_id in interacted_courses:
            recs = self.get_recommendations(course_id, top_n=20)
            for rec in recs:
                cid = rec['course_id']
                score = rec['score']
                
                # Skip if user already interacted with this course
                if cid in interacted_courses:
                    continue
                
                # Aggregate scores (take max)
                if cid not in all_recommendations:
                    all_recommendations[cid] = score
                else:
                    all_recommendations[cid] = max(all_recommendations[cid], score)
        
        # Sort and return top N
        sorted_recs = sorted(
            all_recommendations.items(),
            key=lambda x: x[1],
            reverse=True
        )[:top_n]
        
        return [
            {'course_id': cid, 'score': score, 'algorithm': 'content'}
            for cid, score in sorted_recs
        ]
    
    def get_popular_courses(self, course_df, top_n=20):
        """Recommend popular courses for cold start"""
        # This would normally use enrollment/rating data
        # For now, return random courses
        sample_courses = course_df.sample(min(top_n, len(course_df)))
        return [
            {'course_id': int(row['course_id']), 'score': 0.5, 'algorithm': 'content'}
            for _, row in sample_courses.iterrows()
        ]
    
    def save_model(self, filepath='models/content_based_model.pkl'):
        """Save the trained model"""
        joblib.dump({
            'tfidf': self.tfidf,
            'tfidf_matrix': self.tfidf_matrix,
            'course_ids': self.course_ids,
            'similarity_matrix': self.similarity_matrix
        }, filepath)
        print(f"✓ Model saved to {filepath}")
    
    def load_model(self, filepath='models/content_based_model.pkl'):
        """Load a trained model"""
        data = joblib.load(filepath)
        self.tfidf = data['tfidf']
        self.tfidf_matrix = data['tfidf_matrix']
        self.course_ids = data['course_ids']
        self.similarity_matrix = data['similarity_matrix']
        print(f"✓ Model loaded from {filepath}")
'''
